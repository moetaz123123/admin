<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AdminController extends Controller
{
    public function index()
    {
        // Récupérer les données avec les jointures
        $tenantProjects = DB::table('tenant_projects')
            ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
            ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
            ->select(
                'tenant_projects.id',
                'tenants.id as tenant_id',
                'tenants.name as tenant_name',
                'tenants.email as tenant_email',
                'tenants.subscription_expire_at as tenant_subscription_expire_at',
                'tenant_projects.subscription_expire_at as project_subscription_expire_at',
                'tenant_projects.current_commit_hash',
                'projets.nom_projet',
                'projets.lien_git',
                'tenant_projects.created_at',
                'tenant_projects.updated_at',
                'tenant_projects.mise_a_jour_at'
            )
            ->orderBy('tenant_projects.created_at', 'desc')
            ->get();

        // Collecter toutes les URLs Git uniques
        $gitUrls = $tenantProjects->pluck('lien_git')->filter()->unique()->values();

        // Récupérer tous les commits distants en parallèle (avec timeout réduit)
        $remoteHashes = $this->getMultipleLatestCommitHashes($gitUrls->toArray());

        // Pour chaque projet, assigner les informations de commit
        foreach ($tenantProjects as $project) {
            // Hash du commit stocké en base (local/actuel)
            $localHash = $project->current_commit_hash;

            // Hash du dernier commit distant (depuis le cache)
            $remoteHash = $remoteHashes[$project->lien_git] ?? null;

            // Ajouter les informations au projet
            $project->local_commit_hash = $localHash;
            $project->remote_commit_hash = $remoteHash;
            $project->is_up_to_date = ($localHash && $remoteHash && $localHash === $remoteHash);
            $project->has_git_info = ($localHash || $remoteHash);

            // Récupérer les métadonnées du dernier commit (auteur, date, message) si possible
            $project->last_commit_author = null;
            $project->last_commit_email = null;
            $project->last_commit_date = null;
            $project->last_commit_message = null;

            if (!empty($project->lien_git) && $remoteHash) {
                $commitMeta = $this->getSingleLatestCommitMeta($project->lien_git);
                if (is_array($commitMeta)) {
                    $project->last_commit_author = $commitMeta['author_name'] ?? null;
                    $project->last_commit_email = $commitMeta['author_email'] ?? null;
                    $project->last_commit_date = $commitMeta['author_date'] ?? null;
                    $project->last_commit_message = $commitMeta['message'] ?? null;
                }
            }
        }

        // Récupérer les statistiques du dashboard
        $dashboardStats = $this->getDashboardStats();
        
        return view('welcome', compact('tenantProjects', 'dashboardStats'));
    }

    /**
     * Créer un nouveau projet
     */
    public function storeProject(Request $request)
    {
        Log::info('=== DÉBUT AdminController@storeProject ===');

        // DEBUG DÉTAILLÉ
        Log::info('Données de la requête', [
            'method' => $request->method(),
            'url' => $request->url(),
            'all_input' => $request->all(),
            'input_nom_projet' => $request->input('nom_projet'),
            'input_lien_git' => $request->input('lien_git'),
            'input_description' => $request->input('description'),
            'has_nom_projet' => $request->has('nom_projet'),
            'has_lien_git' => $request->has('lien_git'),
            'filled_nom_projet' => $request->filled('nom_projet'),
            'filled_lien_git' => $request->filled('lien_git'),
            'content_type' => $request->header('Content-Type'),
            'raw_input' => $request->getContent()
        ]);

        try {
            Log::info('Début de la validation des données');

            // Version simplifiée de la validation
            $rules = [
                'nom_projet' => 'required|string|max:255',
                'lien_git' => 'required|string|max:500',
                'description' => 'nullable|string|max:1000'
            ];

            $messages = [
                'nom_projet.required' => 'Le nom du projet est obligatoire.',
                'lien_git.required' => 'Le lien Git est obligatoire.',
            ];

            $validator = \Validator::make($request->all(), $rules, $messages);

            if ($validator->fails()) {
                Log::error('Validation échouée', [
                    'errors' => $validator->errors()->toArray(),
                    'input_data' => $request->all()
                ]);
                return redirect()->back()
                    ->withErrors($validator->errors())
                    ->withInput();
            }

            Log::info('Validation réussie, insertion en base de données');

            // Insertion du projet
            $projectId = DB::table('projets')->insertGetId([
                'nom_projet' => $request->nom_projet,
                'lien_git' => $request->lien_git,
                'description' => $request->description,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            Log::info("Projet créé avec succès", [
                'project_id' => $projectId,
                'nom_projet' => $request->nom_projet
            ]);

            Log::info('=== FIN AdminController@storeProject (succès) ===');
            return redirect()->back()->with('success', "Projet '{$request->nom_projet}' créé avec succès !");

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans AdminController@storeProject ===', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function update($id)
    {
        Log::info('=== DÉBUT AdminController@update ===', ['id' => $id]);

        try {
            Log::info('Récupération des informations du projet');

            // Récupérer les informations du projet ET du tenant
            $projectInfo = DB::table('tenant_projects')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
                ->select(
                    'projets.nom_projet',
                    'projets.lien_git',
                    'tenants.name as tenant_name'
                )
                ->where('tenant_projects.id', $id)
                ->first();

            if (!$projectInfo) {
                Log::warning('Projet non trouvé', ['id' => $id]);
                return redirect()->back()->with('error', 'Projet non trouvé !');
            }

            Log::info('Informations du projet récupérées', [
                'nom_projet' => $projectInfo->nom_projet,
                'tenant_name' => $projectInfo->tenant_name,
                'lien_git' => $projectInfo->lien_git
            ]);

            Log::info('Exécution du script de mise à jour');

            $scriptPath = '/usr/local/bin/update_project.sh';
            $result = $this->runUpdateScript(
                $scriptPath,
                $projectInfo->tenant_name,
                $projectInfo->nom_projet,
                $projectInfo->lien_git
            );

            Log::info('Résultat du script', $result);

            if ($result['success']) {
                Log::info('Script exécuté avec succès, récupération du nouveau commit hash');

                // Récupérer le nouveau commit hash depuis le dépôt distant
                $newCommitHash = $this->getSingleLatestCommitHash($projectInfo->lien_git);

                Log::info('Nouveau commit hash récupéré', ['new_hash' => $newCommitHash]);

                // Mettre à jour les timestamps et le commit hash
                $updateData = [
                    'updated_at' => now(),
                    'mise_a_jour_at' => now()
                ];

                // Ajouter le commit hash si disponible
                if ($newCommitHash) {
                    $updateData['current_commit_hash'] = $newCommitHash;
                    Log::info('Commit hash ajouté aux données de mise à jour');
                }

                DB::table('tenant_projects')
                    ->where('id', $id)
                    ->update($updateData);

                Log::info('=== FIN AdminController@update (succès) ===');
                return redirect()->back()->with('success', 'Projet mis à jour avec succès !');
            } else {
                Log::error('Échec du script de mise à jour', $result);
                return redirect()->back()->with('error', 'Erreur lors de la mise à jour : ' . $result['error']);
            }
        } catch (\Exception $e) {
            Log::error('=== ERREUR dans AdminController@update ===', [
                'id' => $id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la mise à jour.');
        }
    }

    /**
     * Renouveler l'abonnement d'un tenant
     */
    public function renewSubscription(Request $request, $tenantId)
    {
        Log::info('=== DÉBUT AdminController@renewSubscription ===', [
            'tenant_id' => $tenantId,
            'request_data' => $request->all()
        ]);

        try {
            Log::info('Validation des données de renouvellement');

            $request->validate([
                'subscription_expire_at' => 'required|date|after_or_equal:today'
            ], [
                'subscription_expire_at.required' => 'La date d\'expiration est requise.',
                'subscription_expire_at.date' => 'La date d\'expiration doit être une date valide.',
                'subscription_expire_at.after_or_equal' => 'La date d\'expiration doit être égale ou supérieure à aujourd\'hui.'
            ]);

            Log::info('Validation réussie, récupération du tenant');

            // Récupérer les informations du tenant
            $tenant = DB::table('tenants')->where('id', $tenantId)->first();

            if (!$tenant) {
                Log::error("Tenant non trouvé", ['tenant_id' => $tenantId]);
                return redirect()->back()->with('error', 'Tenant non trouvé !');
            }

            Log::info('Tenant trouvé', ['tenant_name' => $tenant->name]);
            Log::info('Mise à jour de la date d\'expiration');

            // Mettre à jour la date d'expiration
            DB::table('tenants')
                ->where('id', $tenantId)
                ->update([
                    'subscription_expire_at' => $request->subscription_expire_at,
                    'updated_at' => now()
                ]);

            Log::info("Abonnement renouvelé avec succès", [
                'tenant_name' => $tenant->name,
                'new_expiration' => $request->subscription_expire_at
            ]);

            Log::info('=== FIN AdminController@renewSubscription (succès) ===');
            return redirect()->back()->with('success', "Abonnement du tenant '{$tenant->name}' renouvelé avec succès jusqu'au " .
                Carbon::parse($request->subscription_expire_at)->format('d/m/Y'));

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Erreur de validation lors du renouvellement', [
                'errors' => $e->errors(),
                'tenant_id' => $tenantId
            ]);
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('=== ERREUR dans AdminController@renewSubscription ===', [
                'tenant_id' => $tenantId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Une erreur est survenue lors du renouvellement de l\'abonnement: ' . $e->getMessage());
        }
    }

    /**
     * Prolonger l'abonnement d'un tenant (raccourci pour +1 mois)
     */
    public function extendSubscription($tenantId)
    {
        Log::info('=== DÉBUT AdminController@extendSubscription ===', ['tenant_id' => $tenantId]);

        try {
            Log::info('Récupération des informations du tenant');

            // Récupérer les informations du tenant
            $tenant = DB::table('tenants')->where('id', $tenantId)->first();

            if (!$tenant) {
                Log::error('Tenant non trouvé', ['tenant_id' => $tenantId]);
                return redirect()->back()->with('error', 'Tenant non trouvé !');
            }

            Log::info('Tenant trouvé, calcul de la nouvelle date', [
                'tenant_name' => $tenant->name,
                'current_expiration' => $tenant->subscription_expire_at
            ]);

            // Calculer la nouvelle date d'expiration (ajouter 1 mois)
            $currentExpiration = $tenant->subscription_expire_at ?
                Carbon::parse($tenant->subscription_expire_at) :
                Carbon::now();

            // Si l'abonnement est déjà expiré, partir de maintenant
            if ($currentExpiration->isPast()) {
                $newExpiration = Carbon::now()->addMonth();
                Log::info('Abonnement expiré, nouvelle date basée sur maintenant');
            } else {
                $newExpiration = $currentExpiration->addMonth();
                Log::info('Abonnement valide, ajout d\'un mois');
            }

            Log::info('Nouvelle date calculée', ['new_expiration' => $newExpiration]);

            // Mettre à jour la date d'expiration
            DB::table('tenants')
                ->where('id', $tenantId)
                ->update([
                    'subscription_expire_at' => $newExpiration,
                    'updated_at' => now()
                ]);

            Log::info("Abonnement prolongé avec succès", [
                'tenant_name' => $tenant->name,
                'new_expiration' => $newExpiration
            ]);

            Log::info('=== FIN AdminController@extendSubscription (succès) ===');
            return redirect()->back()->with('success', "Abonnement du tenant '{$tenant->name}' prolongé d'un mois jusqu'au " .
                $newExpiration->format('d/m/Y'));

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans AdminController@extendSubscription ===', [
                'tenant_id' => $tenantId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la prolongation de l\'abonnement.');
        }
    }

    /**
     * Renouveler l'abonnement d'un projet spécifique (dans tenant_projects)
     */
    public function renewProjectSubscription(Request $request, $id)
    {
        Log::info('=== DÉBUT AdminController@renewProjectSubscription ===', [
            'project_id' => $id,
            'request_data' => $request->all()
        ]);

        try {
            Log::info('Validation des données');

            // Récupérer la date de création du projet pour la validation
            $projectCreatedInfo = DB::table('tenant_projects')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->select('projets.created_at as project_created_at')
                ->where('tenant_projects.id', $id)
                ->first();

            $projectCreatedAt = $projectCreatedInfo ? Carbon::parse($projectCreatedInfo->project_created_at)->format('Y-m-d') : now()->format('Y-m-d');

            $request->validate([
                'subscription_expire_at' => 'required|date|after_or_equal:' . $projectCreatedAt
            ], [
                'subscription_expire_at.required' => 'La date d\'expiration est requise.',
                'subscription_expire_at.date' => 'La date d\'expiration doit être une date valide.',
                'subscription_expire_at.after_or_equal' => 'La date d\'expiration doit être égale ou supérieure à la date de création du projet (' . Carbon::parse($projectCreatedAt)->format('d/m/Y') . ').'
            ]);

            Log::info('Validation réussie, récupération des informations du projet');

            // Récupérer les infos du projet
            $projectInfo = DB::table('tenant_projects')
                ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->select(
                    'tenant_projects.subscription_expire_at',
                    'tenants.name as tenant_name',
                    'projets.nom_projet'
                )
                ->where('tenant_projects.id', $id)
                ->first();

            if (!$projectInfo) {
                Log::error('Projet non trouvé', ['project_id' => $id]);
                return redirect()->back()->with('error', 'Projet non trouvé !');
            }

            Log::info('Projet trouvé', [
                'tenant_name' => $projectInfo->tenant_name,
                'nom_projet' => $projectInfo->nom_projet
            ]);

            Log::info('Mise à jour de l\'abonnement du projet');

            // Mettre à jour le champ subscription_expire_at dans tenant_projects
            DB::table('tenant_projects')
                ->where('id', $id)
                ->update([
                    'subscription_expire_at' => $request->subscription_expire_at,
                    'updated_at' => now()
                ]);

            Log::info("Abonnement du projet renouvelé avec succès", [
                'project_id' => $id,
                'tenant' => $projectInfo->tenant_name,
                'projet' => $projectInfo->nom_projet,
                'new_expiration' => $request->subscription_expire_at
            ]);

            Log::info('=== FIN AdminController@renewProjectSubscription (succès) ===');
            return redirect()->back()->with('success', "Abonnement du projet '{$projectInfo->nom_projet}' renouvelé avec succès jusqu'au " .
                Carbon::parse($request->subscription_expire_at)->format('d/m/Y'));

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Erreur de validation', [
                'errors' => $e->errors(),
                'project_id' => $id
            ]);
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('=== ERREUR dans AdminController@renewProjectSubscription ===', [
                'project_id' => $id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Erreur lors du renouvellement : ' . $e->getMessage());
        }
    }

    /**
     * Obtenir le statut d'un projet (pour debug/monitoring)
     */
    public function getProjectStatus($id)
    {
        Log::info('=== DÉBUT AdminController@getProjectStatus ===', ['project_id' => $id]);

        try {
            Log::info('Récupération des informations du projet');

            $projectInfo = DB::table('tenant_projects')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
                ->select(
                    'projets.nom_projet',
                    'tenants.name as tenant_name',
                    'tenant_projects.updated_at',
                    'tenant_projects.current_commit_hash'
                )
                ->where('tenant_projects.id', $id)
                ->first();

            if (!$projectInfo) {
                Log::error('Projet non trouvé pour getProjectStatus', ['project_id' => $id]);
                return response()->json(['error' => 'Projet non trouvé'], 404);
            }

            Log::info('Projet trouvé', [
                'tenant_name' => $projectInfo->tenant_name,
                'nom_projet' => $projectInfo->nom_projet,
                'current_hash' => $projectInfo->current_commit_hash
            ]);

            $response = [
                'tenant' => $projectInfo->tenant_name,
                'project' => $projectInfo->nom_projet,
                'last_update' => $projectInfo->updated_at,
                'current_commit_hash' => $projectInfo->current_commit_hash
            ];

            Log::info('=== FIN AdminController@getProjectStatus (succès) ===', $response);
            return response()->json($response);

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans AdminController@getProjectStatus ===', [
                'project_id' => $id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Erreur lors de la vérification'], 500);
        }
    }

    /**
     * Valider une URL Git (version simplifiée)
     */
    private function validateGitUrl($url)
    {
        Log::info('=== DÉBUT validateGitUrl ===', ['url' => $url]);

        try {
            // Vérification basique : doit être une URL valide
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                Log::warning("URL invalide selon filter_var", ['url' => $url]);
                return false;
            }

            Log::info('URL valide selon filter_var');

            // Vérifier que c'est bien une plateforme Git connue ou contient des mots-clés Git
            $gitPlatforms = [
                'github.com',
                'gitlab.com',
                'bitbucket.org',
                'git@',
                '.git'
            ];

            $urlLower = strtolower($url);
            foreach ($gitPlatforms as $platform) {
                if (strpos($urlLower, $platform) !== false) {
                    Log::info("URL Git validée (contient: {$platform})", ['url' => $url]);
                    return true;
                }
            }

            // Si l'URL contient '//' et semble être un dépôt, on l'accepte
            if (preg_match('/^https?:\/\/[^\/]+\/[^\/]+\/[^\/]+/', $url)) {
                Log::info("URL Git validée (pattern générique)", ['url' => $url]);
                return true;
            }

            Log::warning("URL Git rejetée", ['url' => $url]);
            return false;

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans validateGitUrl ===', [
                'url' => $url,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return true; // En cas d'erreur, on laisse passer
        }
    }

    /**
     * Exécuter le script de mise à jour avec les bons paramètres
     */
    private function runUpdateScript($scriptPath, $tenantName, $projectName, $gitUrl)
    {
        Log::info('=== DÉBUT runUpdateScript ===', [
            'script_path' => $scriptPath,
            'tenant_name' => $tenantName,
            'project_name' => $projectName,
            'git_url' => $gitUrl
        ]);

        try {
            // Vérifier que le script existe
            if (!file_exists($scriptPath)) {
                Log::error('Script de mise à jour non trouvé', ['path' => $scriptPath]);
                return [
                    'success' => false,
                    'error' => 'Script de mise à jour non trouvé : ' . $scriptPath
                ];
            }

            Log::info('Script trouvé, préparation de l\'exécution');

            // Exécuter le script avec les 3 paramètres requis
            Log::info('Exécution du script avec sudo...');

            $result = Process::timeout(300)->run([ // Timeout de 5 minutes
                'sudo',
                $scriptPath,
                $tenantName,    // Paramètre 1: nom du tenant
                $projectName,   // Paramètre 2: nom du projet
                $gitUrl         // Paramètre 3: URL git
            ]);

            Log::info('Script exécuté', [
                'successful' => $result->successful(),
                'output' => $result->output(),
                'error_output' => $result->errorOutput()
            ]);

            if ($result->successful()) {
                Log::info("Script de mise à jour exécuté avec succès");
                return [
                    'success' => true,
                    'output' => $result->output()
                ];
            } else {
                $errorOutput = $result->errorOutput();
                Log::error("Erreur lors de l'exécution du script", [
                    'error_output' => $errorOutput
                ]);
                return [
                    'success' => false,
                    'error' => $errorOutput ?: 'Erreur inconnue lors de l\'exécution du script'
                ];
            }
        } catch (\Exception $e) {
            Log::error('=== ERREUR dans runUpdateScript ===', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtenir les hashs des derniers commits de plusieurs dépôts Git en parallèle
     */
    private function getMultipleLatestCommitHashes(array $gitUrls)
    {
        Log::info('=== DÉBUT getMultipleLatestCommitHashes ===', [
            'urls_count' => count($gitUrls),
            'urls' => $gitUrls
        ]);

        $results = [];

        try {
            // Créer toutes les commandes en parallèle avec timeout réduit
            $commands = [];
            foreach ($gitUrls as $gitUrl) {
                if ($gitUrl) {
                    $commands[$gitUrl] = [
                        'git', 'ls-remote', $gitUrl, 'HEAD'
                    ];
                }
            }

            Log::info('Exécution de ' . count($commands) . ' commandes git ls-remote en parallèle');

            // Exécuter toutes les commandes avec un timeout réduit
            foreach ($commands as $gitUrl => $command) {
                try {
                    $result = Process::timeout(10)->run($command); // Timeout réduit à 10 secondes

                    if ($result->successful()) {
                        $output = trim($result->output());
                        $parts = explode("\t", $output);
                        $hash = $parts[0] ?? null;

                        if ($hash) {
                            $results[$gitUrl] = $hash;
                            Log::info('Hash récupéré avec succès', [
                                'git_url' => $gitUrl,
                                'hash' => substr($hash, 0, 8) . '...'
                            ]);
                        }
                    } else {
                        Log::warning('Échec de récupération du hash', [
                            'git_url' => $gitUrl,
                            'error' => $result->errorOutput()
                        ]);
                        $results[$gitUrl] = null;
                    }
                } catch (\Exception $e) {
                    Log::error('Erreur lors de la récupération du hash', [
                        'git_url' => $gitUrl,
                        'error' => $e->getMessage()
                    ]);
                    $results[$gitUrl] = null;
                }
            }

            Log::info('=== FIN getMultipleLatestCommitHashes ===', [
                'successful_count' => count(array_filter($results)),
                'total_count' => count($results)
            ]);

            return $results;

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans getMultipleLatestCommitHashes ===', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // Retourner un tableau avec des valeurs null en cas d'erreur
            return array_fill_keys($gitUrls, null);
        }
    }

    /**
     * Obtenir le hash du dernier commit d'un dépôt Git (version simple pour un seul dépôt)
     */
    private function getSingleLatestCommitHash($gitUrl)
    {
        Log::info('=== DÉBUT getSingleLatestCommitHash ===', ['git_url' => $gitUrl]);

        try {
            Log::info('Exécution de git ls-remote');

            // Commande pour obtenir le dernier commit sans cloner le dépôt
            $result = Process::timeout(10)->run([
                'git', 'ls-remote', $gitUrl, 'HEAD'
            ]);

            Log::info('Commande git ls-remote exécutée', [
                'successful' => $result->successful(),
                'output' => $result->output(),
                'error_output' => $result->errorOutput()
            ]);

            if ($result->successful()) {
                $output = trim($result->output());
                Log::info('Sortie brute de git ls-remote', ['output' => $output]);

                // Le format est : "hash\tHEAD"
                $parts = explode("\t", $output);
                $hash = $parts[0] ?? null;

                Log::info('Hash extrait', ['hash' => $hash]);
                return $hash;
            }

            Log::warning("Impossible d'obtenir le hash du commit distant", [
                'git_url' => $gitUrl,
                'error_output' => $result->errorOutput()
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('=== ERREUR dans getSingleLatestCommitHash ===', [
                'git_url' => $gitUrl,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Récupérer les métadonnées du dernier commit (auteur, email, date, message)
     * à partir d'une URL Git distante, sans cloner le dépôt.
     * Retourne null si l'information n'est pas disponible.
     */
    private function getSingleLatestCommitMeta(string $gitUrl): ?array
    {
        try {
            // 1) Récupérer le hash du dernier commit distant
            $hash = $this->getSingleLatestCommitHash($gitUrl);
            if (!$hash) {
                return null;
            }

            // 2) Déterminer le provider (GitHub/GitLab) et extraire owner/repo
            $repo = $this->parseGitRepositoryFromUrl($gitUrl);
            if (!$repo) {
                return [
                    'hash' => $hash,
                    'author_name' => null,
                    'author_email' => null,
                    'author_date' => null,
                    'message' => null,
                    'provider' => null,
                ];
            }

            $provider = $repo['provider'];
            $owner = $repo['owner'];
            $name = $repo['name'];

            if ($provider === 'github') {
                return $this->getLatestCommitInfoFromGitHub($owner, $name, $hash);
            }

            if ($provider === 'gitlab') {
                return $this->getLatestCommitInfoFromGitLab($owner, $name, $hash);
            }

            return [
                'hash' => $hash,
                'author_name' => null,
                'author_email' => null,
                'author_date' => null,
                'message' => null,
                'provider' => $provider,
            ];
        } catch (\Exception $e) {
            Log::error('=== ERREUR dans getSingleLatestCommitMeta ===', [
                'git_url' => $gitUrl,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return null;
        }
    }

    /**
     * Parser une URL Git pour extraire provider/owner/name
     * Supporte les formats HTTPS et SSH.
     */
    private function parseGitRepositoryFromUrl(string $gitUrl): ?array
    {
        try {
            $url = $gitUrl;
            $provider = null;
            $host = '';
            $path = '';

            if (preg_match('/^git@([^:]+):(.+)$/', $url, $m)) {
                // SSH: git@github.com:owner/repo.git
                $host = strtolower(trim($m[1]));
                $path = trim($m[2]);
            } elseif (preg_match('/^https?:\/\/([^\/]+)\/(.+)$/i', $url, $m)) {
                // HTTPS: https://github.com/owner/repo(.git)
                $host = strtolower(trim($m[1]));
                $path = trim($m[2]);
            } else {
                return null;
            }

            if (str_ends_with($path, '.git')) {
                $path = substr($path, 0, -4);
            }

            // Enlever éventuels segments supplémentaires (branches, etc.)
            // On garde owner/repo au début
            $parts = explode('/', $path);
            if (count($parts) < 2) {
                return null;
            }
            $owner = $parts[0];
            $name = $parts[1];

            if ($host === 'github.com') {
                $provider = 'github';
            } elseif ($host === 'gitlab.com') {
                $provider = 'gitlab';
            } else {
                $provider = $host; // provider inconnu/privé
            }

            return [
                'provider' => $provider,
                'owner' => $owner,
                'name' => $name,
            ];
        } catch (\Exception $e) {
            Log::error('Erreur lors du parsing de l\'URL Git', [
                'git_url' => $gitUrl,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Récupérer les infos du commit depuis l'API GitHub
     */
    private function getLatestCommitInfoFromGitHub(string $owner, string $repo, string $sha): ?array
    {
        $url = "https://api.github.com/repos/{$owner}/{$repo}/commits/{$sha}";
        $headers = [
            'User-Agent: admin-dashboard',
            'Accept: application/vnd.github+json',
        ];

        $token = env('GITHUB_TOKEN');
        if (!empty($token)) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $json = $this->httpGetJson($url, $headers);
        if ($json) {
            $commit = $json['commit'] ?? null;
            return [
                'hash' => $sha,
                'author_name' => $commit['author']['name'] ?? ($json['author']['login'] ?? null),
                'author_email' => $commit['author']['email'] ?? null,
                'author_date' => $commit['author']['date'] ?? null,
                'message' => $commit['message'] ?? null,
                'provider' => 'github',
            ];
        }

        // Fallback sans token/API: parser la page HTML publique du commit
        $fallback = $this->getGithubCommitMetaFromHtml($owner, $repo, $sha);
        if ($fallback) {
            return $fallback;
        }

        return [
            'hash' => $sha,
            'author_name' => null,
            'author_email' => null,
            'author_date' => null,
            'message' => null,
            'provider' => 'github',
        ];
    }

    /**
     * Récupérer les infos du commit depuis l'API GitLab
     */
    private function getLatestCommitInfoFromGitLab(string $owner, string $repo, string $sha): ?array
    {
        // Le projet GitLab doit être encodé owner%2Frepo
        $project = rawurlencode($owner . '/' . $repo);
        $url = "https://gitlab.com/api/v4/projects/{$project}/repository/commits/{$sha}";
        $headers = [
            'Accept: application/json',
        ];

        $token = env('GITLAB_TOKEN');
        if (!empty($token)) {
            $headers[] = 'PRIVATE-TOKEN: ' . $token;
        }

        $json = $this->httpGetJson($url, $headers);
        if ($json) {
            return [
                'hash' => $sha,
                'author_name' => $json['author_name'] ?? null,
                'author_email' => $json['author_email'] ?? null,
                'author_date' => $json['created_at'] ?? null,
                'message' => $json['message'] ?? null,
                'provider' => 'gitlab',
            ];
        }

        // Fallback sans token/API: parser la page HTML publique du commit
        $fallback = $this->getGitlabCommitMetaFromHtml($owner, $repo, $sha);
        if ($fallback) {
            return $fallback;
        }

        return [
            'hash' => $sha,
            'author_name' => null,
            'author_email' => null,
            'author_date' => null,
            'message' => null,
            'provider' => 'gitlab',
        ];
    }

    /**
     * Effectuer une requête HTTP GET et retourner le JSON décodé
     */
    private function httpGetJson(string $url, array $headers = []): ?array
    {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            if (!empty($headers)) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }

            $response = curl_exec($ch);
            if ($response === false) {
                Log::warning('Requête HTTP échouée', [
                    'url' => $url,
                    'error' => curl_error($ch),
                ]);
                curl_close($ch);
                return null;
            }

            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($status < 200 || $status >= 300) {
                Log::warning('Réponse HTTP non 2xx', [
                    'url' => $url,
                    'status' => $status,
                ]);
                return null;
            }

            $decoded = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning('Décodage JSON échoué', [
                    'url' => $url,
                    'json_error' => json_last_error_msg(),
                ]);
                return null;
            }

            return $decoded;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la requête HTTP JSON', [
                'url' => $url,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * GET simple et retourner la chaîne de réponse (pour parsing HTML)
     */
    private function httpGetString(string $url, array $headers = []): ?string
    {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            if (!empty($headers)) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }

            $response = curl_exec($ch);
            if ($response === false) {
                Log::warning('Requête HTTP échouée (string)', [
                    'url' => $url,
                    'error' => curl_error($ch),
                ]);
                curl_close($ch);
                return null;
            }

            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($status < 200 || $status >= 300) {
                Log::warning('Réponse HTTP non 2xx (string)', [
                    'url' => $url,
                    'status' => $status,
                ]);
                return null;
            }

            return $response;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la requête HTTP string', [
                'url' => $url,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Fallback GitHub: parser la page HTML du commit public
     */
    private function getGithubCommitMetaFromHtml(string $owner, string $repo, string $sha): ?array
    {
        $url = "https://github.com/{$owner}/{$repo}/commit/{$sha}";
        $html = $this->httpGetString($url, ['User-Agent: admin-dashboard']);
        if (!$html) {
            return null;
        }

        // Extraire auteur (login ou nom), date ISO et message (approx)
        $authorName = null;
        if (preg_match('/<a[^>]*class=\"commit-author[^\"]*\"[^>]*>([^<]+)<\/a>/', $html, $m)) {
            $authorName = trim(html_entity_decode($m[1]));
        }
        $authorDate = null;
        if (preg_match('/<relative-time[^>]*datetime=\"([^\"]+)\"/i', $html, $m)) {
            $authorDate = $m[1];
        }
        $message = null;
        if (preg_match('/<div[^>]*class=\"markdown-body[^\"]*\"[^>]*>([\s\S]*?)<\/div>/', $html, $m)) {
            $msg = strip_tags($m[1]);
            $message = trim(html_entity_decode($msg));
        }

        return [
            'hash' => $sha,
            'author_name' => $authorName,
            'author_email' => null,
            'author_date' => $authorDate,
            'message' => $message,
            'provider' => 'github',
        ];
    }

    /**
     * Fallback GitLab: parser la page HTML du commit public
     */
    private function getGitlabCommitMetaFromHtml(string $owner, string $repo, string $sha): ?array
    {
        $project = $owner . '/' . $repo;
        $url = 'https://gitlab.com/' . $project . '/-/commit/' . $sha;
        $html = $this->httpGetString($url, ['User-Agent: admin-dashboard']);
        if (!$html) {
            return null;
        }

        $authorName = null;
        if (preg_match('/<a[^>]*class=\"js-user-link[^\"]*\"[^>]*>([^<]+)<\/a>/', $html, $m)) {
            $authorName = trim(html_entity_decode($m[1]));
        }
        $authorDate = null;
        if (preg_match('/<time[^>]*datetime=\"([^\"]+)\"/i', $html, $m)) {
            $authorDate = $m[1];
        }
        $message = null;
        if (preg_match('/<pre[^>]*class=\"commit-message[^\"]*\"[^>]*>([\s\S]*?)<\/pre>/', $html, $m)) {
            $msg = strip_tags($m[1]);
            $message = trim(html_entity_decode($msg));
        }

        return [
            'hash' => $sha,
            'author_name' => $authorName,
            'author_email' => null,
            'author_date' => $authorDate,
            'message' => $message,
            'provider' => 'gitlab',
        ];
    }

    /**
     * Mettre à jour tous les projets d'un tenant
     */
    public function updateAllProjects($tenantId)
    {
        Log::info('=== DÉBUT AdminController@updateAllProjects ===', ['tenant_id' => $tenantId]);

        try {
            // Récupérer tous les projets du tenant
            $tenantProjects = DB::table('tenant_projects')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
                ->select(
                    'tenant_projects.id',
                    'tenant_projects.projet_id',
                    'projets.nom_projet',
                    'projets.lien_git',
                    'tenants.name as tenant_name'
                )
                ->where('tenant_projects.tenant_id', $tenantId)
                ->get();

            if ($tenantProjects->isEmpty()) {
                Log::warning('Aucun projet trouvé pour ce tenant', ['tenant_id' => $tenantId]);
                $errorMessage = 'Aucun projet trouvé pour ce tenant !';
                
                // Vérifier si c'est une requête AJAX
                if (request()->ajax()) {
                    return response()->json(['success' => false, 'error' => $errorMessage]);
                } else {
                    return redirect()->back()->with('error', $errorMessage);
                }
            }

            $tenantName = $tenantProjects->first()->tenant_name;
            Log::info('Projets trouvés pour le tenant', [
                'tenant_name' => $tenantName,
                'projects_count' => $tenantProjects->count()
            ]);

            $scriptPath = '/usr/local/bin/update_project.sh';
            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            // Mettre à jour chaque projet du tenant
            foreach ($tenantProjects as $project) {
                Log::info('Mise à jour du projet', [
                    'project_id' => $project->id,
                    'nom_projet' => $project->nom_projet,
                    'tenant_name' => $project->tenant_name
                ]);

                $result = $this->runUpdateScript(
                    $scriptPath,
                    $project->tenant_name,
                    $project->nom_projet,
                    $project->lien_git
                );

                if ($result['success']) {
                    // Récupérer le nouveau commit hash
                    $newCommitHash = $this->getSingleLatestCommitHash($project->lien_git);

                    // Mettre à jour les timestamps et le commit hash
                    $updateData = [
                        'updated_at' => now(),
                        'mise_a_jour_at' => now()
                    ];

                    if ($newCommitHash) {
                        $updateData['current_commit_hash'] = $newCommitHash;
                    }

                    DB::table('tenant_projects')
                        ->where('id', $project->id)
                        ->update($updateData);

                    $successCount++;
                    Log::info('Projet mis à jour avec succès', [
                        'project_id' => $project->id,
                        'nom_projet' => $project->nom_projet
                    ]);
                } else {
                    $errorCount++;
                    $errors[] = "Projet '{$project->nom_projet}': " . $result['error'];
                    Log::error('Échec de la mise à jour du projet', [
                        'project_id' => $project->id,
                        'nom_projet' => $project->nom_projet,
                        'error' => $result['error']
                    ]);
                }
            }

            // Préparer le message de résultat
            $message = "Mise à jour terminée pour le tenant '{$tenantName}'. ";
            $message .= "Succès: {$successCount}, Échecs: {$errorCount}";

            if ($errorCount > 0) {
                $message .= ". Erreurs: " . implode('; ', array_slice($errors, 0, 3));
                if (count($errors) > 3) {
                    $message .= " et " . (count($errors) - 3) . " autres erreurs";
                }
            }

            Log::info('=== FIN AdminController@updateAllProjects ===', [
                'tenant_name' => $tenantName,
                'success_count' => $successCount,
                'error_count' => $errorCount
            ]);

            // Vérifier si c'est une requête AJAX
            if (request()->ajax()) {
                if ($errorCount === 0) {
                    return response()->json(['success' => true, 'message' => $message]);
                } else {
                    return response()->json(['success' => false, 'message' => $message, 'error' => 'Certains projets n\'ont pas pu être mis à jour']);
                }
            } else {
                // Redirection normale pour les requêtes non-AJAX
                if ($errorCount === 0) {
                    return redirect()->back()->with('success', $message);
                } else {
                    return redirect()->back()->with('warning', $message);
                }
            }

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans AdminController@updateAllProjects ===', [
                'tenant_id' => $tenantId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            $errorMessage = 'Une erreur est survenue lors de la mise à jour : ' . $e->getMessage();
            
            // Vérifier si c'est une requête AJAX
            if (request()->ajax()) {
                return response()->json(['success' => false, 'error' => $errorMessage]);
            } else {
                return redirect()->back()->with('error', $errorMessage);
            }
        }
    }

    /**
     * Supprimer un tenant et tous ses projets associés
     */



public function deleteTenant($tenantId)
    {
        Log::info('=== DÉBUT AdminController@deleteTenant ===', ['tenant_id' => $tenantId]);

        try {
            // Vérifier que le tenant existe
            $tenant = DB::table('tenants')->where('id', $tenantId)->first();

            if (!$tenant) {
                Log::warning('Tentative de suppression d\'un tenant inexistant', ['tenant_id' => $tenantId]);
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Tenant introuvable.');
            }

            Log::info('Tenant trouvé', [
                'tenant_id' => $tenantId,
                'tenant_name' => $tenant->name,
                'tenant_email' => $tenant->email
            ]);

            // Récupérer tous les projets associés à ce tenant
            $tenantProjects = DB::table('tenant_projects')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->where('tenant_projects.tenant_id', $tenantId)
                ->select('tenant_projects.*', 'projets.nom_projet')
                ->get();

            Log::info('Projets associés trouvés', [
                'tenant_id' => $tenantId,
                'projects_count' => $tenantProjects->count()
            ]);

            // Commencer la transaction
            DB::beginTransaction();

            try {
                // Supprimer la configuration Nginx pour le tenant (une seule fois)
                if ($tenantProjects->count() > 0) {
                    Log::info('Suppression de la configuration Nginx pour le tenant', [
                        'tenant_name' => $tenant->name,
                        'projects_count' => $tenantProjects->count()
                    ]);

                    // Supprimer la configuration Nginx (une seule fois par tenant)
                    $this->deleteNginxConfig($tenant->name, '');

                    // Supprimer le certificat SSL du tenant (une seule fois)
                    $this->deleteSSLCertificate($tenant->name);

                    // Supprimer le schéma de base de données du tenant
                    $this->deleteTenantDatabase($tenant->name);
                }

                // Supprimer tous les projets associés au tenant
                foreach ($tenantProjects as $project) {
                    Log::info('Suppression du projet', [
                        'project_id' => $project->id,
                        'projet_id' => $project->projet_id
                    ]);


                    // Supprimer les tables du projet
                    $this->deleteProjectTables($tenant->name, $project->nom_projet);

                    // Supprimer l'entrée dans tenant_projects (association tenant-projet)
                    DB::table('tenant_projects')->where('id', $project->id)->delete();

                    // NE PAS supprimer le projet de la table projets
                    // Le projet reste disponible pour d'autres tenants
                    Log::info('Projet conservé dans la table projets pour réutilisation par d\'autres tenants', [
                        'projet_id' => $project->projet_id,
                        'project_name' => $project->nom_projet
                    ]);
                }

                // Supprimer le tenant
                DB::table('tenants')->where('id', $tenantId)->delete();
                $this->deleteTenantDirectory($tenant->name);

                Log::info('Tenant supprimé avec succès', [
                    'tenant_id' => $tenantId,
                    'tenant_name' => $tenant->name
                ]);

                // Valider la transaction
                DB::commit();

                 return redirect()->route('admin.dashboard')
                           ->with('deleted', 'Tenant "' . $tenant->name . '" supprimé avec succès, avec tous ses projets et configurations.');

            } catch (\Exception $e) {
                // Annuler la transaction en cas d'erreur
                DB::rollBack();

                Log::error('Erreur lors de la suppression du tenant', [
                    'tenant_id' => $tenantId,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);

                return redirect()->route('admin.dashboard')
                    ->with('error', 'Erreur lors de la suppression du tenant : ' . $e->getMessage());
            }

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans deleteTenant ===', [
                'tenant_id' => $tenantId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return redirect()->route('admin.dashboard')
                ->with('error', 'Erreur lors de la suppression du tenant : ' . $e->getMessage());
        }
    }


    /**
     * Supprimer la configuration Nginx pour un tenant
     */
    private function deleteNginxConfig($tenantName, $projectName = '')
    {
        try {
            Log::info('=== DÉBUT deleteNginxConfig ===', [
                'tenant_name' => $tenantName
            ]);


            // Chemin vers le fichier de configuration Nginx (basé sur le tenant)
            $nginxConfigPath = "/etc/nginx/sites-available/{$tenantName}";
            $nginxEnabledPath = "/etc/nginx/sites-enabled/{$tenantName}";

            // Supprimer le lien symbolique dans sites-enabled
            if (file_exists($nginxEnabledPath)) {
                $result = Process::run("sudo rm -f {$nginxEnabledPath}");

                if ($result->successful()) {
                    Log::info('Lien symbolique Nginx supprimé', [
                        'path' => $nginxEnabledPath
                    ]);
                } else {
                    Log::warning('Erreur lors de la suppression du lien symbolique Nginx', [
                        'path' => $nginxEnabledPath,
                        'error' => $result->errorOutput()
                    ]);
                }
            }

            // Supprimer le fichier de configuration dans sites-available
            if (file_exists($nginxConfigPath)) {
                $result = Process::run("sudo rm -f {$nginxConfigPath}");

                if ($result->successful()) {
                    Log::info('Fichier de configuration Nginx supprimé', [
                        'path' => $nginxConfigPath
                    ]);
                } else {
                    Log::warning('Erreur lors de la suppression du fichier de configuration Nginx', [
                        'path' => $nginxConfigPath,
                        'error' => $result->errorOutput()
                    ]);
                }
            }

            // Recharger la configuration Nginx
            $reloadResult = Process::run("sudo nginx -t && sudo systemctl reload nginx");

            if ($reloadResult->successful()) {
                Log::info('Configuration Nginx rechargée avec succès');
            } else {
                Log::warning('Erreur lors du rechargement de Nginx', [
                    'error' => $reloadResult->errorOutput()
                ]);
            }

            Log::info('=== FIN deleteNginxConfig ===');

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans deleteNginxConfig ===', [
                'tenant_name' => $tenantName,
                'project_name' => $projectName,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
    }

/**
 * Supprimer le certificat SSL d'un tenant via certbot
 */
private function deleteSSLCertificate(string $tenantName): void
{
    try {
        $certName = $tenantName . '.cokitana.ddnsfree.com';
        Log::info('Tentative de suppression du certificat SSL', ['cert_name' => $certName]);

        // Vérifier d'abord si le certificat existe
        $checkResult = Process::timeout(30)->run("sudo certbot certificates");

        if ($checkResult->successful()) {
            $output = $checkResult->output();

            // Vérifier si le certificat existe dans la liste
            if (strpos($output, $certName) !== false) {
                Log::info('Certificat trouvé, suppression en cours', ['cert_name' => $certName]);

                // Le certificat existe, procéder à la suppression
                $deleteResult = Process::timeout(60)->run("sudo certbot delete --cert-name {$certName} --non-interactive");

                if ($deleteResult->successful()) {
                    Log::info('Certificat SSL supprimé avec succès', ['cert_name' => $certName]);
                } else {
                    Log::warning('Échec de suppression du certificat SSL', [
                        'cert_name' => $certName,
                        'error' => $deleteResult->errorOutput()
                    ]);
                }
            } else {
                Log::info('Certificat SSL non trouvé (déjà supprimé ou jamais créé)', [
                    'cert_name' => $certName
                ]);
            }
        } else {
            Log::warning('Impossible de lister les certificats SSL', [
                'error' => $checkResult->errorOutput()
            ]);
        }

    } catch (\Exception $e) {
        Log::error('Erreur lors de la suppression du certificat SSL', [
            'tenant' => $tenantName,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
    }
}

    /**
     * Supprimer un projet individuel
     */
    public function deleteProject($projectId)
    {
        Log::info('=== DÉBUT AdminController@deleteProject ===', ['project_id' => $projectId]);

        try {
            // Récupérer les informations du projet
            $project = DB::table('tenant_projects')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
                ->where('tenant_projects.id', $projectId)
                ->select('tenant_projects.*', 'projets.nom_projet', 'tenants.name as tenant_name')
                ->first();

            if (!$project) {
                Log::warning('Tentative de suppression d\'un projet inexistant', ['project_id' => $projectId]);
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Projet introuvable.');
            }

            Log::info('Projet trouvé', [
                'project_id' => $projectId,
                'project_name' => $project->nom_projet,
                'tenant_name' => $project->tenant_name
            ]);

            // Commencer la transaction
            DB::beginTransaction();

            try {
                // Supprimer le chemin du projet
                $this->deleteProjectPath($project->tenant_name, $project->nom_projet);

                // Supprimer les tables du projet
                $this->deleteProjectTables($project->tenant_name, $project->nom_projet);

                // Supprimer l'entrée dans tenant_projects (association tenant-projet)
                DB::table('tenant_projects')->where('id', $projectId)->delete();

                // NE PAS supprimer le projet de la table projets
                // Le projet reste disponible pour d'autres tenants
                Log::info('Projet conservé dans la table projets pour réutilisation par d\'autres tenants', [
                    'projet_id' => $project->projet_id,
                    'project_name' => $project->nom_projet
                ]);

                // Valider la transaction
                DB::commit();

                Log::info('Projet supprimé avec succès', [
                    'project_id' => $projectId,
                    'project_name' => $project->nom_projet
                ]);

                return redirect()->route('admin.dashboard')
                    ->with('success', 'Projet "' . $project->nom_projet . '" supprimé avec succès.');

            } catch (\Exception $e) {
                // Annuler la transaction en cas d'erreur
                DB::rollBack();

                Log::error('Erreur lors de la suppression du projet', [
                    'project_id' => $projectId,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);

                return redirect()->route('admin.dashboard')
                    ->with('error', 'Erreur lors de la suppression du projet : ' . $e->getMessage());
            }

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans deleteProject ===', [
                'project_id' => $projectId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return redirect()->route('admin.dashboard')
                ->with('error', 'Erreur lors de la suppression du projet : ' . $e->getMessage());
        }
    }

    /**
     * Supprimer le chemin d'un projet
     */
    private function deleteProjectPath($tenantName, $projectName)
    {
        try {
            Log::info('=== DÉBUT deleteProjectPath ===', [
                'tenant_name' => $tenantName,
                'project_name' => $projectName
            ]);

            // Chemin du projet à supprimer
            $projectPath = "/home/{$tenantName}/htdocs/www.{$tenantName}.localhost/{$projectName}";

            Log::info('Suppression du chemin du projet', ['path' => $projectPath]);

            // Vérifier si le chemin existe
            if (is_dir($projectPath)) {
                // Supprimer le répertoire du projet et tout son contenu
                $result = Process::run("sudo rm -rf {$projectPath}");

                if ($result->successful()) {
                    Log::info('Chemin du projet supprimé avec succès', [
                        'path' => $projectPath
                    ]);
                } else {
                    Log::warning('Erreur lors de la suppression du chemin du projet', [
                        'path' => $projectPath,
                        'error' => $result->errorOutput()
                    ]);
                }
            } else {
                Log::info('Chemin du projet n\'existe pas', ['path' => $projectPath]);
            }

            Log::info('=== FIN deleteProjectPath ===');

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans deleteProjectPath ===', [
                'tenant_name' => $tenantName,
                'project_name' => $projectName,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
    }



    /**
     * Supprimer le schéma de base de données d'un tenant
     */
    private function deleteTenantDatabase($tenantName)
    {
        try {
            Log::info('=== DÉBUT deleteTenantDatabase ===', [
                'tenant_name' => $tenantName
            ]);

            // Liste des schémas à supprimer (principal + test)
            $schemasToDelete = [
                "tenant_{$tenantName}",           // Schéma principal
                "tenant_{$tenantName}_test"       // Schéma de test
            ];

            $dbPassword = env('DB_PASSWORD', '');
            $dbUser = env('DB_USERNAME', 'root');

            // Supprimer chaque schéma
            foreach ($schemasToDelete as $schemaName) {
                Log::info('Suppression du schéma de base de données', ['schema_name' => $schemaName]);

                // Méthode 1: Avec mot de passe
                if (!empty($dbPassword)) {
                    $result = Process::run("mysql -u {$dbUser} -p{$dbPassword} -e \"DROP DATABASE IF EXISTS {$schemaName};\"");
                } else {
                    // Méthode 2: Sans mot de passe (root sans mot de passe)
                    $result = Process::run("mysql -u {$dbUser} -e \"DROP DATABASE IF EXISTS {$schemaName};\"");
                }

                if ($result->successful()) {
                    Log::info('Schéma de base de données supprimé avec succès', [
                        'schema_name' => $schemaName
                    ]);
                } else {
                    Log::warning('Erreur lors de la suppression du schéma de base de données', [
                        'schema_name' => $schemaName,
                        'error' => $result->errorOutput()
                    ]);
                }
            }

            Log::info('=== FIN deleteTenantDatabase ===');

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans deleteTenantDatabase ===', [
                'tenant_name' => $tenantName,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
    }

    /**
     * Supprimer les tables d'un projet spécifique dans le schéma du tenant
     */
    private function deleteProjectTables($tenantName, $projectName)
    {
        try {
            Log::info('=== DÉBUT deleteProjectTables ===', [
                'tenant_name' => $tenantName,
                'project_name' => $projectName
            ]);

            // Nom du schéma de base de données du tenant
            $schemaName = "tenant_{$tenantName}";

            Log::info('Suppression des tables du projet dans le schéma', [
                'schema_name' => $schemaName,
                'project_name' => $projectName
            ]);

            // Liste des tables à supprimer pour ce projet
            $tablesToDelete = [
                "{$projectName}_cache",
                "{$projectName}_cache_locks",
                "{$projectName}_failed_jobs",
                "{$projectName}_jobs",
                "{$projectName}_job_batches",
                "{$projectName}_migrations",
                "{$projectName}_password_reset_tokens",
                "{$projectName}_sessions",
                "{$projectName}_users"
            ];

            $dbPassword = env('DB_PASSWORD', '');
            $dbUser = env('DB_USERNAME', 'root');

            // Supprimer chaque table du projet
            foreach ($tablesToDelete as $tableName) {
                $fullTableName = "{$schemaName}.{$tableName}";

                Log::info('Suppression de la table', ['table' => $fullTableName]);

                // Méthode 1: Avec mot de passe
                if (!empty($dbPassword)) {
                    $result = Process::run("mysql -u {$dbUser} -p{$dbPassword} -e \"DROP TABLE IF EXISTS {$fullTableName};\"");
                } else {
                    // Méthode 2: Sans mot de passe (root sans mot de passe)
                    $result = Process::run("mysql -u {$dbUser} -e \"DROP TABLE IF EXISTS {$fullTableName};\"");
                }

                if ($result->successful()) {
                    Log::info('Table supprimée avec succès', ['table' => $fullTableName]);
                } else {
                    Log::warning('Erreur lors de la suppression de la table', [
                        'table' => $fullTableName,
                        'error' => $result->errorOutput()
                    ]);
                }
            }

            Log::info('=== FIN deleteProjectTables ===');

        } catch (\Exception $e) {
            Log::error('=== ERREUR dans deleteProjectTables ===', [
                'tenant_name' => $tenantName,
                'project_name' => $projectName,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
    }
   /**
 * Supprimer complètement le dossier d'un tenant
 */
private function deleteTenantDirectory($tenantName)
{
    try {
        Log::info('=== DÉBUT deleteTenantDirectory ===', [
            'tenant_name' => $tenantName
        ]);

        // Chemin complet du dossier du tenant à supprimer
        $tenantPath = "/home/{$tenantName}";

        Log::info('Suppression complète du dossier du tenant', ['path' => $tenantPath]);

        // Vérifier si le dossier existe
        if (is_dir($tenantPath)) {
            // Supprimer complètement le répertoire du tenant et tout son contenu
            $result = Process::timeout(120)->run("sudo rm -rf {$tenantPath}");

            if ($result->successful()) {
                Log::info('Dossier du tenant supprimé avec succès', [
                    'path' => $tenantPath
                ]);
            } else {
                Log::warning('Erreur lors de la suppression du dossier du tenant', [
                    'path' => $tenantPath,
                    'error' => $result->errorOutput()
                ]);
            }
        } else {
            Log::info('Dossier du tenant n\'existe pas', ['path' => $tenantPath]);
        }

        // Supprimer l'utilisateur système associé au tenant
        Log::info('Suppression de l\'utilisateur système du tenant', ['username' => $tenantName]);
        $userdelResult = Process::timeout(60)->run("sudo userdel -r {$tenantName}");

        if ($userdelResult->successful()) {
            Log::info('Utilisateur système supprimé avec succès', [
                'username' => $tenantName
            ]);
        } else {
            Log::warning('Erreur lors de la suppression de l\'utilisateur système', [
                'username' => $tenantName,
                'error' => $userdelResult->errorOutput()
            ]);
        }

        Log::info('=== FIN deleteTenantDirectory ===');

    } catch (\Exception $e) {
        Log::error('=== ERREUR dans deleteTenantDirectory ===', [
            'tenant_name' => $tenantName,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
    }
}

/**
 * Récupérer toutes les statistiques pour le dashboard
 */
private function getDashboardStats()
{
    try {
        $stats = [];

        // 1. Statistiques des projets par type
        $projectStats = DB::table('tenant_projects')
            ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
            ->select('projets.nom_projet', DB::raw('COUNT(*) as usage_count'))
            ->groupBy('projets.nom_projet', 'projets.id')
            ->orderBy('usage_count', 'desc')
            ->get();

        $stats['project_usage'] = $projectStats;

        // 2. Projet le plus utilisé
        $mostUsedProject = $projectStats->first();
        $stats['most_used_project'] = $mostUsedProject;

        // 3. Nombre total de tenants
        $totalTenants = DB::table('tenants')->count();
        $stats['total_tenants'] = $totalTenants;
        
        Log::info('Statistiques des tenants', ['total_tenants' => $totalTenants]);

        // 4. Nombre total de projets
        $totalProjects = DB::table('projets')->count();
        $stats['total_projects'] = $totalProjects;
        
        Log::info('Statistiques des projets', ['total_projects' => $totalProjects]);

        // 5. Tenants avec abonnements actifs
        $activeTenants = DB::table('tenants')
            ->where('subscription_expire_at', '>', now())
            ->count();
        $stats['active_tenants'] = $activeTenants;

        // 6. NOUVEAU: Projets expirés (remplace tenants expirés)
        $expiredProjects = DB::table('tenant_projects')
            ->where('subscription_expire_at', '<', now())
            ->count();
        $stats['expired_projects'] = $expiredProjects;

        // 7. Projets expirant bientôt (dans les 10 prochains jours)
        $expiringSoonProjects = DB::table('tenant_projects')
            ->where('subscription_expire_at', '>', now())
             ->where('subscription_expire_at', '<', now()->addDays(30))
            ->count();
        $stats['expiring_soon_projects'] = $expiringSoonProjects;

        // 8. Projets mis à jour récemment (dans les 7 derniers jours)
        $recentlyUpdatedProjects = DB::table('tenant_projects')
            ->where('mise_a_jour_at', '>', now()->subDays(7))
            ->count();
        $stats['recently_updated_projects'] = $recentlyUpdatedProjects;

        // 9. Projets jamais mis à jour
        $neverUpdatedProjects = DB::table('tenant_projects')
            ->whereNull('mise_a_jour_at')
            ->count();
        $stats['never_updated_projects'] = $neverUpdatedProjects;

        // 10. Projets avec des informations Git
        $projectsWithGit = DB::table('tenant_projects')
            ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
            ->whereNotNull('projets.lien_git')
            ->where('projets.lien_git', '!=', '')
            ->count();
        $stats['projects_with_git'] = $projectsWithGit;

        // 11. Projets sans informations Git
        $projectsWithoutGit = DB::table('tenant_projects')
            ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
            ->where(function($query) {
                $query->whereNull('projets.lien_git')
                      ->orWhere('projets.lien_git', '');
            })
            ->count();
        $stats['projects_without_git'] = $projectsWithoutGit;

        // 12. Répartition des projets par type (top 5)
        $projectTypeDistribution = DB::table('tenant_projects')
            ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
            ->select('projets.nom_projet', DB::raw('COUNT(*) as usage_count'))
            ->groupBy('projets.nom_projet', 'projets.id')
            ->orderBy('usage_count', 'desc')
            ->limit(5)
            ->get();
        $stats['project_type_distribution'] = $projectTypeDistribution;

        // 13. Tenants avec le plus de projets
        $tenantsWithMostProjects = DB::table('tenant_projects')
            ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
            ->select('tenants.name', DB::raw('COUNT(*) as project_count'))
            ->groupBy('tenants.id', 'tenants.name')
            ->orderBy('project_count', 'desc')
            ->limit(5)
            ->get();
        $stats['tenants_with_most_projects'] = $tenantsWithMostProjects;

        // 14. Statistiques des mises à jour par mois (6 derniers mois)
        $monthlyUpdates = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthName = $month->format('M Y');
            $monthStart = $month->startOfMonth();
            $monthEnd = $month->copy()->endOfMonth();

            $updateCount = DB::table('tenant_projects')
                ->whereBetween('mise_a_jour_at', [$monthStart, $monthEnd])
                ->count();

            $monthlyUpdates[] = [
                'month' => $monthName,
                'count' => $updateCount
            ];
        }
        $stats['monthly_updates'] = $monthlyUpdates;

        // 15. NOUVEAU: Données de performance pour les graphiques en temps réel
        $performanceData = [];
        $timeSlots = ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00', '24:00'];
        
        foreach ($timeSlots as $time) {
            $performanceData[] = [
                'time' => $time,
                'active_tenants' => $activeTenants,
                'total_projects' => $totalProjects,
                'recent_updates' => $recentlyUpdatedProjects
            ];
        }
        $stats['performance_data'] = $performanceData;

        // 16. NOUVEAU: Métriques détaillées avec données réelles
        $detailedMetrics = [
            'expiring_soon_projects' => $expiringSoonProjects,
            'recently_updated_projects' => $recentlyUpdatedProjects,
            'never_updated_projects' => $neverUpdatedProjects,
            'projects_with_git' => $projectsWithGit
        ];
        $stats['detailed_metrics'] = $detailedMetrics;

        return $stats;

    } catch (\Exception $e) {
        Log::error('Erreur lors de la récupération des statistiques', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);

        return [];
    }
}
    /**
     * Afficher la page des statistiques
     */
    public function showStats()
    {
        $stats = $this->getDashboardStats();
        return view('auth.stats', compact('stats'));
    }


public function updateTenantEmail(Request $request, $id)
{
    try {
        // Validation
        $request->validate([
            'email' => 'required|email|max:255|unique:tenants,email,' . $id
        ]);

        // Rechercher le tenant par ID
        $tenant = DB::table('tenants')->where('id', $id)->first();

        if (!$tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant introuvable'
            ], 404);
        }

        // Mettre à jour l'email avec updated_at
        DB::table('tenants')
            ->where('id', $id)
            ->update([
                'email' => $request->email,
                'updated_at' => now()
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Email mis à jour avec succès',
            'new_email' => $request->email
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation échouée : ' . implode(', ', $e->validator->errors()->all()),
            'errors' => $e->validator->errors()
        ], 422);

    } catch (\Exception $e) {
        \Log::error('Erreur mise à jour email tenant: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Erreur serveur lors de la mise à jour'
        ], 500);
    }
}




}



