<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class AdminAuthController extends Controller
{
    /**
     * Afficher le formulaire de connexion admin
     */
    public function showLoginForm()
    {
        // Si l'admin est déjà connecté, rediriger vers le dashboard
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    /**
     * Traiter la tentative de connexion admin
     */
    public function login(Request $request)
    {
        // Validation des données
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:6',
        ], [
            'email.required' => 'L\'adresse email est requise.',
            'email.email' => 'L\'adresse email doit être valide.',
            'password.required' => 'Le mot de passe est requis.',
            'password.min' => 'Le mot de passe doit contenir au moins 6 caractères.',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput($request->except('password'));
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');

        try {
            // Vérifier si l'utilisateur existe dans la base de données
            $user = User::where('email', $credentials['email'])->first();

            if (!$user) {
                return back()
                    ->withErrors(['credentials' => 'Ces identifiants ne correspondent à aucun compte administrateur.'])
                    ->withInput($request->except('password'));
            }

            // Vérifier le mot de passe
            if (!Hash::check($credentials['password'], $user->password)) {
                return back()
                    ->withErrors(['credentials' => 'Le mot de passe est incorrect.'])
                    ->withInput($request->except('password'));
            }

            // Connecter l'utilisateur
            Auth::login($user, $remember);

            // Mettre à jour la dernière connexion
            $user->update([
                'last_login_at' => now(),
            ]);

            // Rediriger vers le dashboard avec un message de succès
            return redirect()
                ->route('admin.dashboard')
                ->with('success', 'Connexion réussie ! Bienvenue dans le panneau d\'administration.');

        } catch (\Exception $e) {
            return back()
                ->withErrors(['general' => 'Une erreur est survenue lors de la connexion. Veuillez réessayer.'])
                ->withInput($request->except('password'));
        }
    }

    /**
     * Déconnecter l'admin
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'Vous avez été déconnecté avec succès.');
    }

    /**
     * Créer un compte administrateur (pour la première installation)
     * Cette méthode peut être appelée via une route protégée ou un seeder
     */
    public function createAdminAccount($email = 'admin@admin.com', $password = 'admin123')
    {
        try {
            // Vérifier si un admin existe déjà
            $existingAdmin = User::where('email', $email)->first();
            
            if ($existingAdmin) {
                return [
                    'success' => false,
                    'message' => 'Un compte administrateur existe déjà avec cet email.'
                ];
            }

            // Créer le compte admin
            $admin = User::create([
                'name' => 'Administrateur',
                'email' => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'success' => true,
                'message' => 'Compte administrateur créé avec succès.',
                'admin' => $admin
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la création du compte administrateur : ' . $e->getMessage()
            ];
        }
    }
}
