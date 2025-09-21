<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        :root {
            --primary: #3b82f6;
            --secondary: #6366f1;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #06b6d4;
            --dark: #1f2937;
            --light: #f8fafc;
            --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
            --spacing-md: 1rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            line-height: 1.6;
            max-width: 100%;
            overflow-x: hidden;
        }

        /* Nouveau style de navigation */
        .admin-header {
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: white;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 20' fill='rgba(255,255,255,0.03)'%3e%3cdefs%3e%3cpattern id='grid' width='10' height='10' patternUnits='userSpaceOnUse'%3e%3cpath d='M 10 0 L 0 0 0 10' fill='none' stroke='rgba(255,255,255,0.1)' stroke-width='0.5'/%3e%3c/pattern%3e%3c/defs%3e%3crect width='100' height='20' fill='url(%23grid)'/%3e%3c/svg%3e") repeat;
            pointer-events: none;
            z-index: 1;
        }

        .admin-header .container {
            position: relative;
            z-index: 2;
        }

        .admin-header h1 {
            font-size: 2.25rem;
            font-weight: 700;
            margin: 0;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .admin-header p {
            font-size: 1.125rem;
            margin: 0;
            opacity: 0.9;
        }

        .header-actions {
            display: flex;
            gap: var(--spacing-md);
            align-items: center;
            flex-wrap: wrap;
        }

        .back-btn {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600;
            padding: 0.4rem 0.5rem !important;
            border-radius: 25px;
            transition: all 0.2s ease;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .back-btn:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.4);
        }

        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* Cartes de statistiques simplifiées */
        .modern-stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
            position: relative;
            height: auto;
            min-height: 180px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .modern-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .stat-icon-modern {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: white;
        }

        .modern-stat-card.primary .stat-icon-modern { 
            background: var(--primary); 
        }
        .modern-stat-card.success .stat-icon-modern { 
            background: var(--success); 
        }
        .modern-stat-card.warning .stat-icon-modern { 
            background: var(--warning); 
        }
        .modern-stat-card.danger .stat-icon-modern { 
            background: var(--danger); 
        }
        .modern-stat-card.info .stat-icon-modern { 
            background: var(--info); 
        }

        .stat-trend {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .stat-trend:not(.down) {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .stat-trend.down {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .stat-value-modern {
            font-size: 2.25rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .stat-label-modern {
            font-size: 0.9rem;
            color: #64748b;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-description {
            font-size: 0.8rem;
            color: #9ca3af;
            margin-top: 0.5rem;
        }

        /* Cartes de graphiques */
        .modern-chart-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid #e2e8f0;
            margin-bottom: 2rem;
            transition: all 0.2s ease;
        }

        .modern-chart-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .modern-section-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .modern-section-title .icon {
            width: 45px;
            height: 45px;
            background: var(--primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
        }

        .chart-container {
            position: relative;
            height: 350px;
            margin: 1rem 0;
        }

        /* Tableaux simplifiés */
        .modern-stats-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
        }

        .modern-stats-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .ultra-modern-table {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .ultra-modern-table th {
            background: #f8fafc;
            border: none;
            padding: 1rem;
            font-weight: 600;
            color: #374151;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .ultra-modern-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .ultra-modern-table tr:hover {
            background: #f8fafc;
        }

        .ultra-modern-table tr:last-child td {
            border-bottom: none;
        }

        .badge-modern {
            padding: 0.5rem 1rem;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Progress bars */
        .progress {
            height: 6px;
            border-radius: 3px;
            background: #e2e8f0;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-bar {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        /* Footer */
        .footer-custom {
            background: white;
            padding: 1.5rem 0;
            margin-top: 3rem;
            border-top: 1px solid #e2e8f0;
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-header h1 {
                font-size: 2rem;
            }
            
            .stat-value-modern {
                font-size: 1.75rem;
            }
            
            .modern-stat-card, .modern-chart-card, .modern-stats-card {
                padding: 1rem;
            }
            
            .chart-container {
                height: 300px;
            }
        }

        @media (max-width: 576px) {
            .stat-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .back-btn {
                font-size: 0.85rem;
                padding: 0.5rem 1rem !important;
            }

            .header-actions {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Nouveau header avec le style admin-header -->
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1>Statistiques Avancées</h1>
                    <p>Analyse en temps réel de vos données et performances système</p>
                </div>
                <div class="col-lg-4">
                    <div class="header-actions justify-content-end">
                        <a href="#" onclick="history.back()" class="back-btn">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour au Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Cartes de statistiques principales avec données dynamiques -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="modern-stat-card primary">
                    <div class="stat-header">
                        <div class="stat-icon-modern">
                            <i class="fas fa-project-diagram"></i>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            Actif
                        </div>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value-modern">{{ $stats['total_projects'] ?? 0 }}</div>
                        <div class="stat-label-modern">Total Projets</div>
                        <div class="stat-description">Projets dans le système</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="modern-stat-card success">
                    <div class="stat-header">
                        <div class="stat-icon-modern">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            Stable
                        </div>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value-modern">{{ $stats['total_tenants'] ?? 0 }}</div>
                        <div class="stat-label-modern">Total Tenants</div>
                        <div class="stat-description">Tenants enregistrés</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="modern-stat-card danger">
                    <div class="stat-header">
                        <div class="stat-icon-modern">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-trend down">
                            <i class="fas fa-arrow-down"></i>
                            Action requise
                        </div>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value-modern">{{ $stats['expired_projects'] ?? 0 }}</div>
                        <div class="stat-label-modern">Projets Expirés</div>
                        <div class="stat-description">Nécessitent une attention</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="modern-stat-card warning">
                    <div class="stat-header">
                        <div class="stat-icon-modern">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-eye"></i>
                            À surveiller
                        </div>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value-modern">{{ $stats['expiring_soon_projects'] ?? 0 }}</div>
                        <div class="stat-label-modern">Expirent Bientôt</div>
                        <div class="stat-description">Renouvellement requis</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphiques avec données dynamiques -->
        <div class="row mb-5">
            <div class="col-xl-8 mb-4">
                <div class="modern-chart-card">
                    <h4 class="modern-section-title">
                        <div class="icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        Évolution des mises à jour mensuelles
                    </h4>
                    <div class="chart-container">
                        <canvas id="monthlyUpdatesChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 mb-4">
                <div class="modern-chart-card">
                    <h4 class="modern-section-title">
                        <div class="icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        Répartition projets
                    </h4>
                    <div class="chart-container">
                        <canvas id="projectDistributionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableaux avec données dynamiques conservées -->
        <div class="row mb-5">
            <div class="col-12 mb-4">
                <div class="modern-stats-card">
                    <h4 class="modern-section-title">
                        <div class="icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        Top 5 Projets Populaires
                    </h4>
                    <div class="ultra-modern-table">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Projet</th>
                                    <th class="text-center">Utilisations</th>
                                    <th class="text-center">Pourcentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stats['project_type_distribution'] ?? [] as $project)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="stat-icon-modern me-3" style="width: 40px; height: 40px; font-size: 1rem; background: var(--primary);">
                                                    <i class="fas fa-project-diagram"></i>
                                                </div>
                                                <div>
                                                    <strong>{{ $project->nom_projet }}</strong>
                                                    <div class="text-muted small">Projet actif</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-modern text-white" style="background: var(--success);">{{ $project->usage_count }}</span>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $total = collect($stats['project_type_distribution'])->sum('usage_count');
                                                $percentage = $total > 0 ? round(($project->usage_count / $total) * 100, 1) : 0;
                                            @endphp
                                            <div class="d-flex flex-column align-items-center">
                                                <span class="fw-bold" style="color: var(--primary);">{{ $percentage }}%</span>
                                                <div class="progress" style="width: 60px;">
                                                    <div class="progress-bar" style="width: {{ $percentage }}%; background: var(--primary);"></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            <div class="d-flex flex-column align-items-center">
                                                <i class="fas fa-info-circle fa-2x mb-2 text-muted"></i>
                                                <p class="mb-0">Aucun projet disponible</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="modern-stats-card">
                    <h4 class="modern-section-title">
                        <div class="icon">
                            <i class="fas fa-user-friends"></i>
                        </div>
                        Top 5 Tenants Actifs
                    </h4>
                    <div class="ultra-modern-table">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Tenant</th>
                                    <th class="text-center">Projets</th>
                                    <th class="text-center">Rang</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stats['tenants_with_most_projects'] ?? [] as $index => $tenant)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="stat-icon-modern me-3" style="width: 40px; height: 40px; font-size: 0.9rem; background: var(--primary);">
                                                    {{ strtoupper(substr($tenant->name, 0, 2)) }}
                                                </div>
                                                <div>
                                                    <strong>{{ $tenant->name }}</strong>
                                                    <div class="text-muted small">Tenant actif</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-modern text-white" style="background: var(--success);">{{ $tenant->project_count }}</span>
                                        </td>
                                        <td class="text-center">
                                            @if($index === 0)
                                                <i class="fas fa-crown text-warning fa-lg" title="1ère place"></i>
                                            @elseif($index === 1)
                                                <i class="fas fa-medal text-secondary fa-lg" title="2ème place"></i>
                                            @elseif($index === 2)
                                                <i class="fas fa-award text-info fa-lg" title="3ème place"></i>
                                            @else
                                                <span class="fw-bold">{{ $index + 1 }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            <div class="d-flex flex-column align-items-center">
                                                <i class="fas fa-info-circle fa-2x mb-2 text-muted"></i>
                                                <p class="mb-0">Aucun tenant disponible</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer-custom">
        <div class="container">
            <small style="color: #6b7280;">
                <i class="fas fa-chart-line me-2"></i>
                © Copy Right Cokitana. Tous droits réservés
            </small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Données dynamiques depuis le contrôleur
        const monthlyData = @json($stats['monthly_updates'] ?? []);
        const projectData = @json($stats['project_type_distribution'] ?? []);

        // Graphique des mises à jour mensuelles
        const monthlyCtx = document.getElementById('monthlyUpdatesChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: monthlyData.map(item => item.month),
                datasets: [{
                    label: 'Mises à jour',
                    data: monthlyData.map(item => item.count),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#3b82f6',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.5)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Graphique de répartition des projets
        const projectCtx = document.getElementById('projectDistributionChart').getContext('2d');
        new Chart(projectCtx, {
            type: 'doughnut',
            data: {
                labels: projectData.map(item => item.nom_projet),
                datasets: [{
                    data: projectData.map(item => item.usage_count),
                    backgroundColor: [
                        '#3b82f6',
                        '#10b981',
                        '#f59e0b',
                        '#06b6d4',
                        '#ef4444'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff',
                    cutout: '60%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });

        // Animation simple des valeurs au chargement
        document.addEventListener('DOMContentLoaded', function() {
            const statValues = document.querySelectorAll('.stat-value-modern');
            statValues.forEach((element, index) => {
                const finalValue = parseInt(element.textContent) || 0;
                element.textContent = '0';
                
                setTimeout(() => {
                    let current = 0;
                    const increment = Math.max(1, finalValue / 30);
                    
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= finalValue) {
                            clearInterval(timer);
                            element.textContent = finalValue;
                        } else {
                            element.textContent = Math.floor(current);
                        }
                    }, 50);
                }, index * 100);
            });
        });
    </script>
</body>
</html>
