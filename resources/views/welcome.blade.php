<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestion des Projets</title>
      <link rel="stylesheet" href="{{ asset('styles.css') }}">


    <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
</head>
<body>

    <!-- Loading overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="spinner-border text-primary mb-3" role="status">
                <span class="visually-hidden">Chargement...</span>
            </div>
            <h5>Mise à jour en cours...</h5>
            <p class="text-muted mb-0">Veuillez patienter pendant l'exécution du script.</p>
        </div>
    </div>

    <!-- Drawer pour ajouter un projet -->
    <div class="drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>
    <div class="drawer" id="projectDrawer">
        <div class="drawer-header">
            <button type="button" class="drawer-close" onclick="closeDrawer()">
                <i class="fas fa-times"></i>
            </button>
            <h4 class="mb-1">
                <i class="fas fa-plus-circle me-2"></i>
                Nouveau Projet
            </h4>
            <p class="mb-0 opacity-75">Créer un nouveau projet dans le système</p>
        </div>

        <!-- Formulaire déplacé ici pour englober tout -->
        <form id="drawerProjectForm" method="POST" action="{{ route('admin.project.store') }}">
            @csrf
            <div class="drawer-content">
                <!-- Champ Nom du projet -->
                <div class="mb-4">
                    <div class="form-floating">
                        <input type="text" 
                               class="form-control" 
                               id="drawer_nom_projet" 
                               name="nom_projet" 
                               placeholder="Ex: mon-projet-client, api_v2, john_portfolio"
                               required
                               pattern="[a-zA-Z0-9\-_]+"
                               title="Seuls les lettres, chiffres, tirets et underscores sont autorisés">
                        <label for="drawer_nom_projet">
                            <i class="fas fa-project-diagram me-2"></i>Nom du projet *
                        </label>
                    </div>
                    <div class="form-text">
                        Exemples : <code style="background-color: #fff3cd; color: #856404; padding: 0.125rem 0.25rem; border-radius: 3px;">site-client</code>, 
                        <code style="background-color: #fff3cd; color: #856404; padding: 0.125rem 0.25rem; border-radius: 3px;">app_v2</code>
                        <br>Caractères autorisés : lettres, chiffres, <code style="background-color: #fff3cd; color: #856404; padding: 0.125rem 0.25rem; border-radius: 3px;">-</code>, <code style="background-color: #fff3cd; color: #856404; padding: 0.125rem 0.25rem; border-radius: 3px;">_</code>
                    </div>
                </div>

                <!-- Champ Lien Git -->
                <div class="mb-4">
                    <div class="form-floating">
                        <input type="url" 
                               class="form-control" 
                               id="drawer_lien_git" 
                               name="lien_git" 
                               placeholder="Ex: https://gitlab.com/john/mon-projet.git"
                               required>
                        <label for="drawer_lien_git">
                            <i class="fas fa-code-branch me-2"></i>Lien Git *
                        </label>
                    </div>
                    <div class="form-text">
                        Exemple : <code style="background-color: #fff3cd; color: #856404; padding: 0.125rem 0.25rem; border-radius: 3px;">https://gitlab.com/john/mon-projet.git</code>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="form-floating">
                        <textarea class="form-control" 
                                  id="drawer_description" 
                                  name="description" 
                                  placeholder="Description"
                                  style="height: 80px"></textarea>
                        <label for="drawer_description">
                            <i class="fas fa-align-left me-2"></i>Description (optionnel)
                        </label>
                    </div>
                </div>

                <!-- Aperçu des informations du projet -->
                <div class="preview-card" id="projectPreview" style="display: none;">
                    <div class="preview-header">
                        <i class="fas fa-info-circle"></i>
                        <h6>Détails du projet sélectionné</h6>
                    </div>
                    <div class="preview-body">
                        <div class="preview-item">
                            <div class="preview-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="preview-content">
                                <div class="preview-label">Nom du projet</div>
                                <div class="preview-value" id="previewNameText">-</div>
                            </div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-icon">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div class="preview-content">
                                <div class="preview-label">Date de création</div>
                                <div class="preview-value" id="previewDateText">-</div>
                            </div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-icon">
                                <i class="fab fa-github"></i>
                            </div>
                            <div class="preview-content">
                                <div class="preview-label">Lien Git</div>
                                <div class="preview-value">
                                    <a href="#" id="previewGitText" class="preview-value link" target="_blank">-</a>
                                    <i class="fas fa-external-link-alt ms-1" style="font-size: 0.7rem; color: #9ca3af;"></i>
                                </div>
                            </div>
                        </div>
                        <div class="preview-item" id="previewDesc" style="display: none;">
                            <div class="preview-icon">
                                <i class="fas fa-align-left"></i>
                            </div>
                            <div class="preview-content">
                                <div class="preview-label">Description</div>
                                <div class="preview-value" id="previewDescText">-</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="drawer-footer">
                <button type="button" class="btn btn-secondary" onclick="closeDrawer()">
                    <i class="fas fa-times me-2"></i>Annuler
                </button>
                <button type="submit" class="btn" style="background: #1e40af; color: white; border: none;">
                    <i class="fas fa-plus me-2"></i>Créer le projet
                </button>
            </div>
        </form>
    </div>

<!-- Modal pour la gestion de l'abonnement -->
   <!-- Modal pour la gestion de l'abonnement d'un projet -->
<div class="modal fade" id="subscriptionModal" tabindex="-1" aria-labelledby="subscriptionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="subscriptionModalLabel">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Renouveler l'abonnement du projet
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="subscriptionForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tenant_name" class="form-label">Tenant</label>
                        <input type="text" class="form-control" id="tenant_name" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="project_name" class="form-label">Projet</label>
                        <input type="text" class="form-control" id="project_name" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="current_expiration" class="form-label">Expiration actuelle</label>
                        <input type="text" class="form-control" id="current_expiration" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="subscription_expire_at" class="form-label">Nouvelle date d'expiration</label>
                        <input type="date" class="form-control" id="subscription_expire_at" 
       name="subscription_expire_at" lang="fr" required>

                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>
                        Renouveler
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <!-- En-tête admin -->
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0">
                        <i class="fas fa-cogs me-3"></i>
                        Administration des Projets
                    </h1>
                    <p class="mb-0 mt-2 opacity-75">Gestion des projets et tenants</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="header-actions">
                        <button type="button" class="btn btn-add-project" onclick="openDrawer()">
                            <i class="fas fa-plus me-2"></i>
                            Ajouter un projet
                        </button>
                        <form action="{{ route('admin.logout') }}" method="POST" class="d-inline logout-form">
                            @csrf
                            <button type="submit" class="btn btn-logout" title="Se déconnecter">
                                <i class="fas fa-sign-out-alt me-1"></i>
                                <span class="logout-text">Déconnexion</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenu principal -->
    <div class="container">
        <!-- Carte globale pour tout le contenu -->
        <div class="global-table-card">
            <!-- Filtre de recherche -->
            <div class="filter-controls-flex-row">
                <!-- Search centré -->
                <div class="filter-search">
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" 
                               class="form-control" 
                               id="tenantFilter" 
                               placeholder="Rechercher par nom de tenant..."
                               onkeyup="filterTenants()"
                               autocomplete="off"
                               spellcheck="false"
                               maxlength="100">
                        <button class="btn btn-outline-secondary" type="button" onclick="clearFilter()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <small class="text-muted mt-1 d-block text-center text-md-start">
                        <span id="filterResults"></span>
                    </small>
                </div>

                <!-- Boutons de contrôle -->
                <div class="control-buttons">
                    <button class="btn btn-toggle-view" onclick="toggleAllProjects()" id="toggleBtn">
                        <i class="fas fa-expand-arrows-alt me-1"></i>
                        <span id="toggleText">Tout développer</span>
                    </button>
                    <div class="display-select">
                        <select id="displayLimit" onchange="updateDisplayLimit()">
                            <option value="5" selected>Afficher 5</option>
                            <option value="10">Afficher 10</option>
                            <option value="25">Afficher 25</option>
                            <option value="50">Afficher 50</option>
                            <option value="all">Afficher tous</option>
                        </select>
                    </div>
                </div>
            </div>

        <!-- DESKTOP TABLE VIEW -->
        <div class="responsive-table-wrapper">
            <div class="table-container">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">
                                <i class="fas fa-user me-2"></i>Tenant
                            </th>
                            <th scope="col">
                                <i class="fas fa-envelope me-2"></i>Email
                            </th>
                            <th scope="col">
                                <i class="fas fa-project-diagram me-2"></i>Projets
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $groupedProjects = collect($tenantProjects)->groupBy('tenant_id');
                        @endphp
                        @forelse($groupedProjects as $tenantId => $projects)
                            @php
                                $firstProject = $projects->first();
                            @endphp
                            <tr class="tenant-row" data-tenant-id="{{ $tenantId }}" onclick="toggleProjects('{{ $tenantId }}')">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-chevron-right expand-icon me-3" id="icon-{{ $tenantId }}"></i>
                                        <div>
                                            <strong class="text-truncate-sm">{{ $firstProject->tenant_name }}</strong>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="email-compact">{{ $firstProject->tenant_email }}</div>
                                </td>
                                <td>
                                    <span class="projects-count-display">
                                        <i class="fas fa-folder me-1"></i>
                                        <strong>{{ $projects->count() }}</strong> projet{{ $projects->count() > 1 ? 's' : '' }}
                                    </span>
                                </td>
                            </tr>
                            
                            <!-- Section des projets (collapsible) -->
                            <tbody class="projects-collapse" id="projects-{{ $tenantId }}">
                                <tr class="project-row">
                                    <td colspan="3" class="p-0">
                                        <div class="project-table-wrapper">
                                            <table class="table project-table mb-0">
                                                <thead>
                                                    <tr>
                                                        <th class="ps-5">
                                                            <i class="fas fa-project-diagram me-2"></i>Nom du Projet
                                                        </th>
                                                        <th>
                                                            <i class="fas fa-calendar-times me-2"></i>Abonnement Projet
                                                        </th>
                                                        <th>
                                                            <i class="fas fa-calendar-plus me-2"></i>Créé le
                                                        </th>
                                                        <th>
                                                            <i class="fas fa-sync-alt me-2"></i>Dernière MAJ
                                                        </th>
                                                        <th>
                                                            <i class="fas fa-code-branch me-2"></i>Version Git
                                                        </th>
                                                        <th class="text-center sticky-actions">
                                                            <i class="fas fa-tools me-2"></i>Actions
                                                        </th>
                                                    </tr>
                                                </thead>
                                            <tbody>
                                                @foreach($projects as $project)
                                                    <tr>
                                                        <td class="ps-5">
                                                            <span class="status-badge status-active">{{ $project->nom_projet }}</span>
                                                        </td>
                                                        <td>
                                                               {{-- FIX: Utiliser project_subscription_expire_at au lieu de subscription_expire_at --}}
                                                                 @if($project->project_subscription_expire_at)
                                                                   @php
                                                                         $expiration = \Carbon\Carbon::parse($project->project_subscription_expire_at);
                $now = \Carbon\Carbon::now();
                $daysLeft = $now->diffInDays($expiration, false);
                $isExpired = $expiration->isPast();
                $isWarning = !$isExpired && $daysLeft <= 7;
                $daysLeftInt = (int) $daysLeft;
                
                // NOUVEAU : Calcul détaillé du temps restant
                if (!$isExpired) {
                    $totalSeconds = $now->diffInSeconds($expiration, false);
                    $days = floor($totalSeconds / 86400);
                    $hours = floor(($totalSeconds % 86400) / 3600);
                    $minutes = floor(($totalSeconds % 3600) / 60);
                    $seconds = $totalSeconds % 60;
                }
            @endphp
            <span class="subscription-badge {{ $isExpired ? 'subscription-expired' : ($isWarning ? 'subscription-warning' : 'subscription-valid') }}">
                <i class="fas {{ $isExpired ? 'fa-times-circle' : ($isWarning ? 'fa-exclamation-triangle' : 'fa-check-circle') }} me-1"></i>
                {{ $expiration->format('d/m/Y') }}
            </span>
           <small class="text-muted date-compact d-block">
        <!-- NOUVEAU : Compteur en blocs colorés -->
        <div class="countdown-blocks" id="countdown-{{ $project->id }}" 
             data-expiration="{{ $expiration->toISOString() }}">
            <div class="countdown-block">
                <span class="countdown-number" id="days-{{ $project->id }}">{{ $days }}</span>
                <span class="countdown-label">J</span>
            </div>
            <div class="countdown-block">
                <span class="countdown-number" id="hours-{{ $project->id }}">{{ $hours }}</span>
                <span class="countdown-label">H</span>
            </div>
            <div class="countdown-block">
                <span class="countdown-number" id="minutes-{{ $project->id }}">{{ $minutes }}</span>
                <span class="countdown-label">M</span>
            </div>
            <div class="countdown-block">
                <span class="countdown-number" id="seconds-{{ $project->id }}">{{ $seconds }}</span>
                <span class="countdown-label">S</span>
            </div>
        </div>
    </small>
        @else
            <span class="subscription-badge subscription-never">
                <i class="fas fa-question-circle me-1"></i>
                Non défini
            </span>
        @endif
    </td>
                                                        <td>
                                                            <small class="text-muted date-compact">
                                                                {{ \Carbon\Carbon::parse($project->created_at)->format('d/m/Y H:i') }}
                                                            </small>
                                                        </td>
                                                        <td>
                                                            @if($project->mise_a_jour_at)
                                                                @php
                                                                    $miseAJour = \Carbon\Carbon::parse($project->mise_a_jour_at);
                                                                    $isRecent = $miseAJour->diffInHours(now()) < 24;
                                                                @endphp
                                                                <span class="date-badge {{ $isRecent ? 'recent' : '' }}">
                                                                    <i class="fas fa-clock me-1"></i>
                                                                    {{ $miseAJour->format('d/m/Y H:i') }}
                                                                </span>
                                                                <small class="text-muted date-compact d-block">
                                                                    {{ $miseAJour->diffForHumans() }}
                                                                </small>
                                                            @else
                                                                <span class="date-badge never">
                                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                                    Jamais mis à jour
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td>
        @if($project->has_git_info)
            @if($project->is_up_to_date)
                <span class="git-badge git-up-to-date">
                    <i class="fas fa-check-circle me-1"></i>
                    À jour
                </span>
            @else
                <span class="git-badge git-behind">
                    <i class="fas fa-arrow-down me-1"></i>
                    En retard
                </span>
            @endif
            @if($project->local_commit_hash)
                <small class="text-muted date-compact d-block">
                    Local: {{ substr($project->local_commit_hash, 0, 8) }}
                </small>
            @endif
            @if($project->remote_commit_hash && $project->remote_commit_hash !== $project->local_commit_hash)
                <small class="text-muted date-compact d-block">
                    Distant: {{ substr($project->remote_commit_hash, 0, 8) }}
                </small>
            @endif
        @else
            <span class="git-badge git-no-info">
                <i class="fas fa-question-circle me-1"></i>
                Non disponible
            </span>
        @endif
    </td>

    <td class="sticky-actions">
      <div class="project-actions">
        <a class="btn btn-access"
           href="http://{{ $project->tenant_name }}.cokitana.ddnsfree.com/{{ $project->nom_projet }}"
           target="_blank"
           title="Accéder au projet">
          <i class="fas fa-external-link-alt me-1"></i>
          <span class="btn-text">Accéder</span>
        </a>
        <form action="{{ route('admin.update', $project->id) }}" method="POST" class="d-inline update-form">
          @csrf
          @method('PUT')
          <button type="submit"
                  class="btn btn-update update-btn"
                  data-project-name="{{ $project->nom_projet }}"
                  title="Mettre à jour le projet"
                  @if(!$project->lien_git) disabled title="Aucun lien Git configuré" @endif>
            <i class="fas fa-sync-alt"></i>
            <span class="btn-text">Mise à jour</span>
          </button>
        </form>

    <button type="button" 
                                                                        class="btn btn-subscription subscription-btn-project"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#subscriptionModal"
                                                                        data-project-id="{{ $project->id }}"
                                                                        data-tenant-name="{{ $project->tenant_name }}"
                                                                        data-project-name="{{ $project->nom_projet }}"
                                                                        data-current-expiration="{{ $project->project_subscription_expire_at ? \Carbon\Carbon::parse($project->project_subscription_expire_at)->format('Y-m-d') : '' }}"
                                                                        data-renew-route="{{ route('admin.project.renew', $project->id) }}"
                                                                        title="Renouveler l'abonnement">
                                                                    <i class="fas fa-calendar-alt me-1"></i>
     <span class="btn-text">Renouveler</span>

                                                                </button>

      </div>
    </td>

                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                            </tbody>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <h5>Aucun projet trouvé</h5>
                                        <p>Il n'y a actuellement aucun projet associé à un tenant.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MOBILE CARD VIEW -->

<!-- MOBILE CARD VIEW - VERSION CORRIGÉE -->
<div class="mobile-card-container">
    @php
        $groupedProjects = collect($tenantProjects)->groupBy('tenant_id');
    @endphp
    @forelse($groupedProjects as $tenantId => $projects)
        @php
            $firstProject = $projects->first();
        @endphp
        <div class="tenant-card" data-tenant-id="{{ $tenantId }}">
            <div class="tenant-header" onclick="toggleProjects('{{ $tenantId }}')">
                <div class="tenant-info">
                    <div class="tenant-details">
                        <h3>{{ $firstProject->tenant_name }}</h3>
                        <p>{{ $firstProject->tenant_email }}</p>
                    </div>
                    <div class="tenant-meta">
                        <span class="projects-count">{{ $projects->count() }} projet{{ $projects->count() > 1 ? 's' : '' }}</span>
                        <i class="fas fa-chevron-right mobile-chevron" id="mobile-icon-{{ $tenantId }}"></i>
                    </div>
                </div>
            </div>
            
            <!-- CORRECTION: ID corrigé pour correspondre au JavaScript -->
            <div class="projects-list" id="mobile-projects-{{ $tenantId }}">
                @foreach($projects as $project)
                    <div class="project-card">
                        <div class="project-header">
                            <h4 class="project-title">{{ $project->nom_projet }}</h4>
                            @if($project->project_subscription_expire_at)
                                @php
                                    $expiration = \Carbon\Carbon::parse($project->project_subscription_expire_at);
                                    $now = \Carbon\Carbon::now();
                                    $daysLeft = $now->diffInDays($expiration, false);
                                    $isExpired = $expiration->isPast();
                                    $isWarning = !$isExpired && $daysLeft <= 7;
                                @endphp
                                <span class="project-status {{ $isExpired ? 'subscription-expired' : ($isWarning ? 'subscription-warning' : 'subscription-valid') }}">
                                    <i class="fas {{ $isExpired ? 'fa-times-circle' : ($isWarning ? 'fa-exclamation-triangle' : 'fa-check-circle') }} me-1"></i>
                                    {{ $expiration->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="project-status subscription-never">
                                    <i class="fas fa-question-circle me-1"></i>
                                    Non défini
                                </span>
                            @endif
                        </div>
                        <div class="project-meta">
                            <div class="meta-item">
                                <span class="meta-label">Créé le</span>
                                <span class="meta-value">{{ \Carbon\Carbon::parse($project->created_at)->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Dernière MAJ</span>
                                <span class="meta-value">
                                    @if($project->mise_a_jour_at)
                                        {{ \Carbon\Carbon::parse($project->mise_a_jour_at)->format('d/m/Y H:i') }}
                                    @else
                                        Jamais
                                    @endif
                                </span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Git Status</span>
                                <span class="meta-value">
                                    @if($project->has_git_info)
                                        {{ $project->is_up_to_date ? 'À jour' : 'En retard' }}
                                    @else
                                        Non disponible
                                    @endif
                                </span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Expiration</span>
                                <span class="meta-value">
                                    @if($project->project_subscription_expire_at)
                                        {{ \Carbon\Carbon::parse($project->project_subscription_expire_at)->format('d/m/Y') }}
                                        
                                        <!-- NOUVEAU: Compteur en temps réel pour mobile -->
                                        @php
                                            $expiration = \Carbon\Carbon::parse($project->project_subscription_expire_at);
                                            $now = \Carbon\Carbon::now();
                                            if (!$expiration->isPast()) {
                                                $totalSeconds = $now->diffInSeconds($expiration, false);
                                                $days = floor($totalSeconds / 86400);
                                                $hours = floor(($totalSeconds % 86400) / 3600);
                                                $minutes = floor(($totalSeconds % 3600) / 60);
                                                $seconds = $totalSeconds % 60;
                                            }
                                        @endphp
                                        @if(!$expiration->isPast())
                                            <div class="countdown-blocks" 
                                                 id="mobile-countdown-{{ $project->id }}" 
                                                 data-expiration="{{ $expiration->toISOString() }}">
                                                <div class="countdown-block">
                                                    <span class="countdown-number" id="mobile-days-{{ $project->id }}">{{ str_pad($days, 2, '0', STR_PAD_LEFT) }}</span>
                                                    <span class="countdown-label">J</span>
                                                </div>
                                                <div class="countdown-block">
                                                    <span class="countdown-number" id="mobile-hours-{{ $project->id }}">{{ str_pad($hours, 2, '0', STR_PAD_LEFT) }}</span>
                                                    <span class="countdown-label">H</span>
                                                </div>
                                                <div class="countdown-block">
                                                    <span class="countdown-number" id="mobile-minutes-{{ $project->id }}">{{ str_pad($minutes, 2, '0', STR_PAD_LEFT) }}</span>
                                                    <span class="countdown-label">M</span>
                                                </div>
                                                <div class="countdown-block">
                                                    <span class="countdown-number" id="mobile-seconds-{{ $project->id }}">{{ str_pad($seconds, 2, '0', STR_PAD_LEFT) }}</span>
                                                    <span class="countdown-label">S</span>
                                                </div>
                                            </div>
                                        @endif
                                    @else
                                        Non défini
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="project-actions">
                            <a class="btn btn-access" href="http://{{ $project->tenant_name }}.cokitana.ddnsfree.com/{{ $project->nom_projet }}" target="_blank">
                                <i class="fas fa-external-link-alt"></i>
                                Accéder
                            </a>
                            <form action="{{ route('admin.update', $project->id) }}" method="POST" class="d-inline update-form">
                                @csrf
                                @method('PUT')
                                <button type="submit" 
                                        class="btn btn-update update-btn" 
                                        data-project-name="{{ $project->nom_projet }}"
                                        {{ !$project->lien_git ? 'disabled' : '' }}>
                                    <i class="fas fa-sync-alt"></i>
                                    Mise à jour
                                </button>
                            </form>
                            
                            <!-- CORRECTION: Classe corrigée pour la cohérence -->
                            <button type="button" 
                                    class="btn btn-subscription subscription-btn-project"
                                    data-bs-toggle="modal"
                                    data-bs-target="#subscriptionModal"
                                    data-project-id="{{ $project->id }}"
                                    data-tenant-name="{{ $project->tenant_name }}"
                                    data-project-name="{{ $project->nom_projet }}"
                                    data-current-expiration="{{ $project->project_subscription_expire_at ? \Carbon\Carbon::parse($project->project_subscription_expire_at)->format('Y-m-d') : '' }}"
                                    data-renew-route="{{ route('admin.project.renew', $project->id) }}">
                                <i class="fas fa-calendar-alt"></i>
                                Renouveler
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="text-center py-5">
            <div class="text-muted">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <h5>Aucun projet trouvé</h5>
                <p>Il n'y a actuellement aucun projet associé à un tenant.</p>
            </div>
        </div>
    @endforelse
</div>



            <!-- Pagination avec message d'affichage -->
            <div class="pagination-container" id="paginationContainer">
                <!-- Message d'affichage à gauche -->
                <div class="display-info">
                    <span id="displayInfo">Affichage de 5 tenant(s) sur 6</span>
                </div>
                <!-- Pagination à droite -->
                <div class="pagination-buttons">
                    <!-- Les éléments seront générés par JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center">
        <small class="text-muted">
            <i class="fas fa-info-circle me-1"></i>
            Dashboard Admin © {{ now()->format('Y') }}
        </small>
    </footer>
   <!-- Scripts -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
   <script src="{{ asset('admin.js') }}"></script>
</body>
</html>

