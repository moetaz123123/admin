// Variables globales pour les contrôles d'affichage
let currentDisplayLimit = 5;
let allTenantRows = [];
let allTenantCards = []; // NOUVEAU: pour les cartes mobiles
let currentPage = 1;
let itemsPerPage = 5;
let pagination = null;

// Classe Pagination
class Pagination {
    constructor(options = {}) {
        this.currentPage = options.currentPage || 1;
        this.totalPages = options.totalPages || 1;
        this.maxVisiblePages = options.maxVisiblePages || 7;
        this.container = document.getElementById(options.containerId || 'paginationContainer');
        this.onPageChange = options.onPageChange || function() {};
        this.render();
    }

    render() {
        // Trouver le container des boutons de pagination
        const paginationButtons = this.container.querySelector('.pagination-buttons');
        if (!paginationButtons) return;
        
        paginationButtons.innerHTML = '';
        
        const prevBtn = this.createButton('‹', this.currentPage - 1, this.currentPage === 1);
        paginationButtons.appendChild(prevBtn);

        const pageNumbers = this.getVisiblePages();
        pageNumbers.forEach(page => {
            if (page === '...') {
                const dots = document.createElement('span');
                dots.className = 'pagination-dots';
                dots.textContent = '...';
                paginationButtons.appendChild(dots);
            } else {
                const pageBtn = this.createButton(page.toString(), page, false, page === this.currentPage);
                paginationButtons.appendChild(pageBtn);
            }
        });

        const nextBtn = this.createButton('›', this.currentPage + 1, this.currentPage === this.totalPages);
        paginationButtons.appendChild(nextBtn);
    }

    createButton(text, page, disabled = false, active = false) {
        const btn = document.createElement('button');
        btn.className = `pagination-btn ${active ? 'active' : ''}`;
        btn.textContent = text;
        btn.disabled = disabled;
        
        if (!disabled) {
            btn.addEventListener('click', () => {
                if (page !== this.currentPage) {
                    this.goToPage(page);
                }
            });
        }
        return btn;
    }

    getVisiblePages() {
        const pages = [];
        const half = Math.floor(this.maxVisiblePages / 2);
        let start = Math.max(1, this.currentPage - half);
        let end = Math.min(this.totalPages, start + this.maxVisiblePages - 1);
        
        if (end - start < this.maxVisiblePages - 1) {
            start = Math.max(1, end - this.maxVisiblePages + 1);
        }

        if (start > 1) {
            pages.push(1);
            if (start > 2) pages.push('...');
        }

        for (let i = start; i <= end; i++) {
            pages.push(i);
        }

        if (end < this.totalPages) {
            if (end < this.totalPages - 1) pages.push('...');
            pages.push(this.totalPages);
        }

        return pages;
    }

    createGoToSection() {
        // Cette fonction n'est plus utilisée car nous avons supprimé la section "Go to page"
        return;
    }

    goToPage(page) {
        if (page >= 1 && page <= this.totalPages && page !== this.currentPage) {
            this.currentPage = page;
            this.render();
            this.onPageChange(page);
        }
    }

    updateTotalPages(newTotal) {
        this.totalPages = newTotal;
        if (this.currentPage > newTotal) {
            this.currentPage = Math.max(1, newTotal);
        }
        this.render();
    }
}

// NOUVELLE FONCTION: Détecter si on est en mode mobile/tablette/desktop
function isMobileView() {
    return window.innerWidth < 1025; // Desktop à partir de 1025px
}

// Fonction pour forcer le scroll horizontal sur les tableaux
function ensureHorizontalScroll() {
    const tableWrappers = document.querySelectorAll('.project-table-wrapper');
    tableWrappers.forEach(wrapper => {
        if (wrapper.scrollWidth > wrapper.clientWidth) {
            wrapper.style.overflowX = 'auto';
        }
    });
}

// Fonction pour mettre à jour la limite d'affichage
function updateDisplayLimit() {
    const select = document.getElementById('displayLimit');
    const newLimit = select.value;
    
    if (newLimit === 'all') {
        currentDisplayLimit = 'all';
        document.getElementById('paginationContainer').style.display = 'flex';
        applyDisplayLimit();
    } else {
        currentDisplayLimit = parseInt(newLimit);
        itemsPerPage = currentDisplayLimit;
        currentPage = 1;
        
        initializePagination();
        document.getElementById('paginationContainer').style.display = 'flex';
    }
    applyDisplayLimit(); 
    updateDisplayInfo();
}

// FONCTION CORRIGÉE: Compter les éléments visibles selon le mode
function updateDisplayInfo() {
    let totalCount, visibleCount;
    
    if (isMobileView()) {
        totalCount = allTenantCards.length;
        visibleCount = document.querySelectorAll('.tenant-card:not([style*="display: none"])').length;
    } else {
        totalCount = allTenantRows.length;
        visibleCount = document.querySelectorAll('.tenant-row:not([style*="display: none"])').length;
    }

    // Mettre à jour le message dans filterResults
    document.getElementById('filterResults').textContent = 
        currentDisplayLimit === 'all' || visibleCount === totalCount
            ? `Affichage de tous les ${visibleCount} tenants`
            : `Affichage de ${visibleCount} tenant(s) sur ${totalCount}`;

    // Mettre à jour le message dans displayInfo (nouveau)
    const displayInfoElement = document.getElementById('displayInfo');
    if (displayInfoElement) {
        displayInfoElement.textContent = 
            currentDisplayLimit === 'all' || visibleCount === totalCount
                ? `Affichage de tous les ${visibleCount} tenant(s)`
                : `Affichage de ${visibleCount} tenant(s) sur ${totalCount}`;
    }
}

// FONCTION CORRIGÉE: Initialiser la pagination selon le mode
function initializePagination() {
    const filterValue = document.getElementById('tenantFilter').value.toLowerCase();
    let visibleItems;
    
    if (isMobileView()) {
        visibleItems = allTenantCards.filter(card => {
            const tenantName = card.querySelector('.tenant-details h3').textContent.toLowerCase();
            return tenantName.includes(filterValue);
        });
    } else {
        visibleItems = allTenantRows.filter(row => {
            const tenantName = row.querySelector('strong').textContent.toLowerCase();
            return tenantName.includes(filterValue);
        });
    }
    
    const totalPages = Math.ceil(visibleItems.length / itemsPerPage);
    
    if (pagination) {
        pagination.updateTotalPages(totalPages);
        pagination.currentPage = currentPage;
        pagination.render();
    } else {
        pagination = new Pagination({
            currentPage: currentPage,
            totalPages: totalPages,
            maxVisiblePages: 7,
            containerId: 'paginationContainer',
            onPageChange: function(page) {
                currentPage = page;
                applyDisplayLimit();
                updateDisplayInfo();
            }
        });
    }
    
    document.getElementById('paginationContainer').style.display = 'flex';
}

// FONCTION CORRIGÉE: Appliquer les limites selon le mode
function applyDisplayLimit() {
    const filterValue = document.getElementById('tenantFilter').value.toLowerCase();
    
    if (isMobileView()) {
        // Mode mobile - gérer les cartes
        const visibleCards = allTenantCards.filter(card => {
            const tenantName = card.querySelector('.tenant-details h3').textContent.toLowerCase();
            return tenantName.includes(filterValue);
        });

        // Masquer toutes les cartes
        allTenantCards.forEach(card => {
            card.style.display = 'none';
        });

        // Afficher selon le mode
        let cardsToDisplay;
        if (currentDisplayLimit === 'all') {
            cardsToDisplay = visibleCards;
        } else {
            const start = (currentPage - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            cardsToDisplay = visibleCards.slice(start, end);
        }

        cardsToDisplay.forEach(card => {
            card.style.display = '';
        });
    } else {
        // Mode desktop - gérer les lignes de table (code existant)
        const visibleRows = allTenantRows.filter(row => {
            const tenantName = row.querySelector('strong').textContent.toLowerCase();
            return tenantName.includes(filterValue);
        });

        // Masquer toutes les lignes
        allTenantRows.forEach(row => {
            const tenantId = row.getAttribute('data-tenant-id');
            const projectsSection = document.getElementById('projects-' + tenantId);
            row.style.display = 'none';
            if (projectsSection) projectsSection.style.display = 'none';
        });

        // Afficher selon le mode
        let rowsToDisplay;
        if (currentDisplayLimit === 'all') {
            rowsToDisplay = visibleRows;
        } else {
            const start = (currentPage - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            rowsToDisplay = visibleRows.slice(start, end);
        }

        rowsToDisplay.forEach(row => {
            const tenantId = row.getAttribute('data-tenant-id');
            const projectsSection = document.getElementById('projects-' + tenantId);
            row.style.display = '';
            if (projectsSection) projectsSection.style.display = '';
        });
    }

    updateDisplayInfo();
}

// FONCTION CORRIGÉE: Développer tout selon le mode
function expandAll() {
    if (isMobileView()) {
        // Mode mobile - développer les cartes visibles
        document.querySelectorAll('.tenant-card:not([style*="display: none"])').forEach(card => {
            const header = card.querySelector('.tenant-header');
            const projectsList = card.querySelector('.projects-list');
            const chevron = card.querySelector('.mobile-chevron');
            
            if (header && projectsList && chevron) {
                if (!projectsList.classList.contains('show')) {
                    projectsList.classList.add('show');
                    chevron.classList.add('rotated');
                    header.classList.add('expanded');
                }
            }
        });
    } else {
        // Mode desktop - développer les lignes visibles (même logique que mobile)
        document.querySelectorAll('.tenant-row:not([style*="display: none"])').forEach(row => {
            const tenantId = row.getAttribute('data-tenant-id');
            const projectsSection = document.getElementById('projects-' + tenantId);
            const icon = document.getElementById('icon-' + tenantId);
            
            if (projectsSection && !projectsSection.classList.contains('show')) {
                projectsSection.classList.add('show');
                if (icon) icon.classList.add('rotated');
                row.classList.add('expanded');
            }
        });
        
        // Forcer le scroll horizontal après expansion
        setTimeout(ensureHorizontalScroll, 100);
    }
    
    // Mettre à jour l'état du bouton toggle
    updateToggleButtonState();
}

// FONCTION CORRIGÉE: Réduire tout selon le mode
function collapseAll() {
    if (isMobileView()) {
        // Mode mobile - réduire les cartes visibles
        document.querySelectorAll('.tenant-card:not([style*="display: none"])').forEach(card => {
            const header = card.querySelector('.tenant-header');
            const projectsList = card.querySelector('.projects-list');
            const chevron = card.querySelector('.mobile-chevron');
            
            if (header && projectsList && chevron) {
                if (projectsList.classList.contains('show')) {
                    projectsList.classList.remove('show');
                    chevron.classList.remove('rotated');
                    header.classList.remove('expanded');
                }
            }
        });
    } else {
        // Mode desktop - réduire les lignes visibles (même logique que mobile)
        document.querySelectorAll('.tenant-row:not([style*="display: none"])').forEach(row => {
            const tenantId = row.getAttribute('data-tenant-id');
            const projectsSection = document.getElementById('projects-' + tenantId);
            const icon = document.getElementById('icon-' + tenantId);
            
            // Vérifier si la section existe et est développée
            if (projectsSection && projectsSection.classList.contains('show')) {
                projectsSection.classList.remove('show');
                if (icon) icon.classList.remove('rotated');
                row.classList.remove('expanded');
            }
        });
        
        // Masquer aussi toutes les sections de projets développées qui pourraient ne pas être liées aux lignes visibles
        document.querySelectorAll('.projects-collapse.show').forEach(section => {
            section.classList.remove('show');
        });
        
        // Retirer la classe expanded de toutes les lignes
        document.querySelectorAll('.tenant-row.expanded').forEach(row => {
            row.classList.remove('expanded');
        });
        
        // Retirer la rotation de toutes les icônes
        document.querySelectorAll('.expand-icon.rotated').forEach(icon => {
            icon.classList.remove('rotated');
        });
    }
    
    // Mettre à jour l'état du bouton toggle
    updateToggleButtonState();
}

// Fonction pour basculer entre développer/réduire tous les projets
function toggleAllProjects() {
    // Vérifier si tous les projets sont développés selon le mode
    let allExpanded = false;
    if (isMobileView()) {
        const visibleCards = document.querySelectorAll('.tenant-card:not([style*="display: none"])');
        const expandedCards = document.querySelectorAll('.tenant-card:not([style*="display: none"]) .projects-list.show');
        allExpanded = visibleCards.length > 0 && expandedCards.length === visibleCards.length;
    } else {
        // Mode desktop - vérifier s'il y a des sections de projets développées
        const expandedSections = document.querySelectorAll('.projects-collapse.show');
        allExpanded = expandedSections.length > 0;
    }
    
    if (allExpanded) {
        // Réduire tous
        collapseAll();
    } else {
        // Développer tous
        expandAll();
    }
    
    // L'état du bouton sera mis à jour automatiquement par expandAll() ou collapseAll()
}

// FONCTION CORRIGÉE: Filtrer selon le mode avec nouvelle recherche dynamique
function filterTenants() {
    const tenantSearch = document.getElementById('tenantSearch')?.value?.toLowerCase() || '';
    const projectSearch = document.getElementById('projectSearch')?.value?.toLowerCase() || '';
    const subscriptionFilter = document.getElementById('subscriptionFilter')?.value || '';
    const updateFilter = document.getElementById('updateFilter')?.value || '';
    
    // Si aucun filtre n'est actif, afficher tous les tenants
    if (!tenantSearch && !projectSearch && !subscriptionFilter && !updateFilter) {
        allTenantRows.forEach(row => {
            row.style.display = '';
            const tenantId = row.getAttribute('data-tenant-id');
            const projectsSection = document.getElementById('projects-' + tenantId);
            if (projectsSection) projectsSection.style.display = '';
        });
        
        // Supprimer toutes les surbrillances
        document.querySelectorAll('.highlight').forEach(highlight => {
            const parent = highlight.parentNode;
            parent.innerHTML = parent.textContent;
        });
        
        updateSearchStats(allTenantRows.length, allTenantRows.length);
        applyDisplayLimit();
        updateDisplayInfo();
        updateToggleButtonState();
        return;
    }
    
    // Filtrer les tenants selon les critères
    let visibleCount = 0;
    let totalCount = allTenantRows.length;
    
    // Appliquer les filtres sur chaque ligne
    allTenantRows.forEach(row => {
        const tenantId = row.getAttribute('data-tenant-id');
        const projectsSection = document.getElementById('projects-' + tenantId);
        let shouldShow = false;
        
        // Vérifier si le tenant correspond aux critères
        const tenantName = row.querySelector('strong')?.textContent?.toLowerCase() || '';
        const tenantEmail = row.querySelector('.email-compact')?.textContent?.toLowerCase() || '';
        
        // Filtre par nom de tenant
        if (tenantSearch && !tenantName.includes(tenantSearch) && !tenantEmail.includes(tenantSearch)) {
            row.style.display = 'none';
            if (projectsSection) projectsSection.style.display = 'none';
            return;
        }
        
        // Vérifier les projets du tenant
        if (projectsSection) {
            const projectRows = projectsSection.querySelectorAll('tbody tr:not(.project-row)');
            let hasMatchingProjects = false;
            
            projectRows.forEach(projectRow => {
                const projectName = projectRow.querySelector('.status-badge')?.textContent?.toLowerCase() || '';
                const subscriptionBadge = projectRow.querySelector('.subscription-badge');
                const updateBadge = projectRow.querySelector('.date-badge');
                
                let projectMatches = true;
                
                // Filtre par nom de projet
                if (projectSearch && !projectName.includes(projectSearch)) {
                    projectMatches = false;
                }
                
                // Filtre par statut d'abonnement
                if (subscriptionFilter && subscriptionBadge) {
                    const subscriptionStatus = getSubscriptionStatusFromBadge(subscriptionBadge);
                    if (subscriptionStatus !== subscriptionFilter) {
                        projectMatches = false;
                    }
                }
                
                // Filtre par état de mise à jour
                if (updateFilter && updateBadge) {
                    const updateStatus = getUpdateStatusFromBadge(updateBadge);
                    if (updateStatus !== updateFilter) {
                        projectMatches = false;
                    }
                }
                
                if (projectMatches) {
                    hasMatchingProjects = true;
                    // Mettre en surbrillance le projet correspondant
                    if (projectSearch) {
                        highlightProjectName(projectRow, projectSearch);
                    }
                }
            });
            
            // Le tenant est visible s'il a au moins un projet correspondant
            shouldShow = hasMatchingProjects;
            
            if (shouldShow) {
                // Afficher le tenant et ses projets correspondants
                row.style.display = '';
                projectsSection.style.display = '';
                visibleCount++;
            } else {
                // Masquer le tenant et ses projets
                row.style.display = 'none';
                projectsSection.style.display = 'none';
            }
        } else {
            // Si pas de projets, afficher le tenant seulement s'il correspond aux critères de base
            shouldShow = !tenantSearch || tenantName.includes(tenantSearch) || tenantEmail.includes(tenantSearch);
            if (shouldShow) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        }
    });
    
    // Mettre à jour les statistiques
    updateSearchStats(visibleCount, totalCount);
    
    // Appliquer la limite d'affichage et la pagination
    applyDisplayLimit();
    updateDisplayInfo();
    
    if (currentDisplayLimit !== 'all') {
        currentPage = 1;
        initializePagination();
    }
    
    document.getElementById('paginationContainer').style.display = 'flex';
    
    // Mettre à jour l'état du bouton toggle après filtrage
    updateToggleButtonState();
}

// Fonction pour effacer le filtre
function clearFilter() {
    document.getElementById('tenantFilter').value = '';
    currentPage = 1;
    applyDisplayLimit();
    updateDisplayInfo();
    
    if (currentDisplayLimit !== 'all') {
        initializePagination();
    }
    
    document.getElementById('paginationContainer').style.display = 'flex';
    
    // Mettre à jour l'état du bouton toggle après effacement du filtre
    updateToggleButtonState();
}

// FONCTION CORRIGÉE: Toggle des projets selon le mode
function toggleProjects(tenantId) {
    if (isMobileView()) {
        // Mode mobile - toggle des cartes
        const projectsList = document.getElementById('mobile-projects-' + tenantId);
        const chevron = document.getElementById('mobile-icon-' + tenantId);
        const tenantHeader = projectsList ? projectsList.closest('.tenant-card').querySelector('.tenant-header') : null;
        
        if (projectsList && chevron && tenantHeader) {
            if (projectsList.classList.contains('show')) {
                projectsList.classList.remove('show');
                chevron.classList.remove('rotated');
                tenantHeader.classList.remove('expanded');
            } else {
                projectsList.classList.add('show');
                chevron.classList.add('rotated');
                tenantHeader.classList.add('expanded');
            }
        }
    } else {
        // Mode desktop - toggle des lignes de table
        const projectsSection = document.getElementById('projects-' + tenantId);
        const icon = document.getElementById('icon-' + tenantId);
        const tenantRow = document.querySelector(`[data-tenant-id="${tenantId}"]`);
        
        if (projectsSection && tenantRow) {
            if (projectsSection.classList.contains('show')) {
                projectsSection.classList.remove('show');
                if (icon) icon.classList.remove('rotated');
                tenantRow.classList.remove('expanded');
            } else {
                projectsSection.classList.add('show');
                if (icon) icon.classList.add('rotated');
                tenantRow.classList.add('expanded');
                
                // Forcer le scroll horizontal après expansion
                setTimeout(ensureHorizontalScroll, 100);
            }
        }
    }
    
    // Mettre à jour l'état du bouton toggle après chaque toggle individuel
    setTimeout(updateToggleButtonState, 50);
}

// Fonction pour ouvrir le drawer
function openDrawer() {
    const overlay = document.getElementById('drawerOverlay');
    const drawer = document.getElementById('projectDrawer');
    overlay.classList.add('show');
    drawer.classList.add('show');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('drawer_nom_projet').focus(), 300);
}

// Fonction pour fermer le drawer
function closeDrawer() {
    const overlay = document.getElementById('drawerOverlay');
    const drawer = document.getElementById('projectDrawer');
    overlay.classList.remove('show');
    drawer.classList.remove('show');
    document.body.style.overflow = '';
    document.getElementById('drawerProjectForm').reset();
    hidePreview();
}

// Fonction pour mettre à jour l'aperçu
function updatePreview() {
    const nomProjet = document.getElementById('drawer_nom_projet').value.trim();
    const lienGit = document.getElementById('drawer_lien_git').value.trim();
    const description = document.getElementById('drawer_description').value.trim();
    const preview = document.getElementById('projectPreview');

    if (nomProjet || lienGit || description) {
        preview.style.display = 'block';
        setTimeout(() => preview.classList.add('show'), 50);

        document.getElementById('previewNameText').textContent = nomProjet || 'Non défini';
        document.getElementById('previewDateText').textContent = new Date().toLocaleString('fr-FR');

        const gitLink = document.getElementById('previewGitText');
        if (lienGit) {
            gitLink.textContent = lienGit;
            gitLink.href = lienGit;
        } else {
            gitLink.textContent = 'Non défini';
            gitLink.href = '#';
        }

        const descItem = document.getElementById('previewDesc');
        const descText = document.getElementById('previewDescText');
        if (description) {
            descItem.style.display = 'block';
            descText.textContent = description;
        } else {
            descItem.style.display = 'none';
        }
    } else {
        hidePreview();
    }
}

// Fonction pour cacher l'aperçu
function hidePreview() {
    const preview = document.getElementById('projectPreview');
    preview.classList.remove('show');
    setTimeout(() => { preview.style.display = 'none'; }, 300);
}

// FONCTION CORRIGÉE: Mettre à jour les compteurs en temps réel
function updateCountdowns() {
    // Desktop countdowns
    const countdownElements = document.querySelectorAll('[id^="countdown-"]');
    countdownElements.forEach(element => {
        updateSingleCountdown(element);
    });
    
    // Mobile countdowns
    const mobileCountdownElements = document.querySelectorAll('[id^="mobile-countdown-"]');
    mobileCountdownElements.forEach(element => {
        updateSingleCountdown(element, true);
    });
}

// NOUVELLE FONCTION: Mettre à jour un seul compteur
function updateSingleCountdown(element, isMobile = false) {
    const expirationDate = new Date(element.dataset.expiration);
    const now = new Date();
    const timeLeft = expirationDate.getTime() - now.getTime();
    
    // Extraire l'ID du projet
    const projectId = element.id.replace(isMobile ? 'mobile-countdown-' : 'countdown-', '');
    
    // Références aux éléments
    const prefix = isMobile ? 'mobile-' : '';
    const daysElement = document.getElementById(`${prefix}days-${projectId}`);
    const hoursElement = document.getElementById(`${prefix}hours-${projectId}`);
    const minutesElement = document.getElementById(`${prefix}minutes-${projectId}`);
    const secondsElement = document.getElementById(`${prefix}seconds-${projectId}`);
    
    // Créer les éléments de compteur s'ils n'existent pas (pour mobile)
    if (isMobile && !daysElement) {
        createMobileCountdownBlocks(element, projectId, timeLeft);
        return;
    }
    
    // Références aux blocs pour le style
    const allBlocks = element.querySelectorAll('.countdown-block');
    
    if (timeLeft > 0) {
        const days = Math.floor(timeLeft / (1000 * 60 * 60 * 24));
        const hours = Math.floor((timeLeft % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((timeLeft % (1000 * 60)) / 1000);
        
        // Mettre à jour les valeurs
        if (daysElement) daysElement.textContent = String(days).padStart(2, '0');
        if (hoursElement) hoursElement.textContent = String(hours).padStart(2, '0');
        if (minutesElement) minutesElement.textContent = String(minutes).padStart(2, '0');
        if (secondsElement) secondsElement.textContent = String(seconds).padStart(2, '0');
        
        // Appliquer les styles selon le temps restant
        allBlocks.forEach(block => {
            block.classList.remove('warning', 'expired');
            
            if (days === 0 && hours < 24) {
                block.classList.add('warning');
            } else if (days <= 7) {
                block.classList.add('warning');
            }
        });
        
        // Changer le badge parent
        const parentBadge = element.closest(isMobile ? '.project-card' : 'td').querySelector('.subscription-badge, .project-status');
        if (parentBadge) {
            if (days === 0 && hours < 24) {
                parentBadge.className = isMobile ? 'project-status subscription-warning' : 'subscription-badge subscription-warning';
                const icon = parentBadge.querySelector('i');
                if (icon) icon.className = 'fas fa-exclamation-triangle me-1';
            } else if (days <= 7) {
                parentBadge.className = isMobile ? 'project-status subscription-warning' : 'subscription-badge subscription-warning';
                const icon = parentBadge.querySelector('i');
                if (icon) icon.className = 'fas fa-exclamation-triangle me-1';
            }
        }
    } else {
        // Expiré
        if (daysElement) daysElement.textContent = '00';
        if (hoursElement) hoursElement.textContent = '00';
        if (minutesElement) minutesElement.textContent = '00';
        if (secondsElement) secondsElement.textContent = '00';
        
        allBlocks.forEach(block => {
            block.classList.remove('warning');
            block.classList.add('expired');
        });
        
        const parentBadge = element.closest(isMobile ? '.project-card' : 'td').querySelector('.subscription-badge, .project-status');
        if (parentBadge) {
            parentBadge.className = isMobile ? 'project-status subscription-expired' : 'subscription-badge subscription-expired';
            const icon = parentBadge.querySelector('i');
            if (icon) icon.className = 'fas fa-times-circle me-1';
        }
    }
}

// NOUVELLE FONCTION: Créer les blocs de compteur mobile
function createMobileCountdownBlocks(container, projectId, timeLeft) {
    if (timeLeft <= 0) return;
    
    const days = Math.floor(timeLeft / (1000 * 60 * 60 * 24));
    const hours = Math.floor((timeLeft % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((timeLeft % (1000 * 60)) / 1000);
    
    container.innerHTML = `
        <div class="countdown-block">
            <span class="countdown-number" id="mobile-days-${projectId}">${String(days).padStart(2, '0')}</span>
            <span class="countdown-label">J</span>
        </div>
        <div class="countdown-block">
            <span class="countdown-number" id="mobile-hours-${projectId}">${String(hours).padStart(2, '0')}</span>
            <span class="countdown-label">H</span>
        </div>
        <div class="countdown-block">
            <span class="countdown-number" id="mobile-minutes-${projectId}">${String(minutes).padStart(2, '0')}</span>
            <span class="countdown-label">M</span>
        </div>
        <div class="countdown-block">
            <span class="countdown-number" id="mobile-seconds-${projectId}">${String(seconds).padStart(2, '0')}</span>
            <span class="countdown-label">S</span>
        </div>
    `;
}

// ÉVÉNEMENT: Recalculer lors du redimensionnement
window.addEventListener('resize', function() {
    // Recalculer les éléments lors du changement de mode
    setTimeout(() => {
        applyDisplayLimit();
        updateDisplayInfo();
        if (currentDisplayLimit !== 'all') {
            initializePagination();
        }
    }, 100);
});

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // Sauvegarder toutes les lignes ET cartes au chargement
    allTenantRows = Array.from(document.querySelectorAll('.tenant-row'));
    allTenantCards = Array.from(document.querySelectorAll('.tenant-card')); // NOUVEAU
    
    // Lire la valeur par défaut depuis le HTML
    const selectElement = document.getElementById('displayLimit');
    if (selectElement) {
        currentDisplayLimit = selectElement.value;
        
        if (currentDisplayLimit !== 'all') {
            itemsPerPage = parseInt(currentDisplayLimit);
        } else {
            // En mode "all", définir itemsPerPage selon le mode
            itemsPerPage = isMobileView() ? allTenantCards.length || 1 : allTenantRows.length || 1;
        }
        
        initializePagination();
        document.getElementById('paginationContainer').style.display = 'flex';
    }
    
    applyDisplayLimit();
    updateDisplayInfo();

    // Gestion du modal de renouvellement d'abonnement par projet
    document.querySelectorAll('.subscription-btn-project').forEach(btn => {
        btn.addEventListener('click', function() {
            const projectId = this.getAttribute('data-project-id');
            const tenantName = this.getAttribute('data-tenant-name');
            const projectName = this.getAttribute('data-project-name');
            const currentExpiration = this.getAttribute('data-current-expiration');
            const routeUrl = this.getAttribute('data-renew-route');
            
            // Mettre à jour le formulaire du modal
            document.getElementById('tenant_name').value = tenantName;
            document.getElementById('project_name').value = projectName;
            document.getElementById('current_expiration').value = currentExpiration || 'Non définie';

            // Définir la date minimale à demain
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('subscription_expire_at').min = tomorrow.toISOString().split('T')[0];

            // Pré-remplir avec +1 mois si possible
            if (currentExpiration) {
                const currentDate = new Date(currentExpiration);
                const nextMonth = new Date(currentDate);
                nextMonth.setMonth(nextMonth.getMonth() + 1);
                document.getElementById('subscription_expire_at').value = nextMonth.toISOString().split('T')[0];
            } else {
                const nextMonth = new Date();
                nextMonth.setMonth(nextMonth.getMonth() + 1);
                document.getElementById('subscription_expire_at').value = nextMonth.toISOString().split('T')[0];
            }

            // Mettre à jour l'action du formulaire
            document.getElementById('subscriptionForm').action = routeUrl;
        });
    });

    // Validation et aperçu en temps réel pour le drawer
    const nomProjetInput = document.getElementById('drawer_nom_projet');
    const lienGitInput = document.getElementById('drawer_lien_git');
    const descriptionInput = document.getElementById('drawer_description');

    if (nomProjetInput) {
        nomProjetInput.addEventListener('input', function () {
            this.classList.toggle('is-invalid', !/^[a-zA-Z0-9\-_]*$/.test(this.value));
            updatePreview();
        });
    }

    if (lienGitInput) {
        lienGitInput.addEventListener('input', updatePreview);
    }

    if (descriptionInput) {
        descriptionInput.addEventListener('input', updatePreview);
    }

    // Fermer drawer avec Échap
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeDrawer();
    });

    // Gestion du formulaire drawer
    const drawerForm = document.getElementById('drawerProjectForm');
    if (drawerForm) {
        drawerForm.addEventListener('submit', function (e) {
            const nom = document.getElementById('drawer_nom_projet').value.trim();
            const git = document.getElementById('drawer_lien_git').value.trim();

            if (!nom || !git) {
                e.preventDefault();
                alert('Veuillez remplir les champs obligatoires.');
                return;
            }

            if (!/^[a-zA-Z0-9\-_]+$/.test(nom)) {
                e.preventDefault();
                alert('Le nom du projet ne doit contenir que des lettres, chiffres, tirets (-) et underscores (_).');
                return;
            }

            if (!confirm(`Créer le projet "${nom}" ?`)) {
                e.preventDefault();
                return;
            }
        });
    }

    // Gestion des formulaires de mise à jour
    const updateForms = document.querySelectorAll('.update-form');
    const loadingOverlay = document.getElementById('loadingOverlay');

    updateForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const btn = this.querySelector('.update-btn');
            const projectName = btn.getAttribute('data-project-name');
            if (!confirm(`Mettre à jour le projet "${projectName}" ?`)) {
                e.preventDefault();
                return;
            }
            if (loadingOverlay) {
                loadingOverlay.style.display = 'block';
            }
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>En cours...';
        });
    });

    // Initialiser le compteur de résultats
    const totalItems = isMobileView() ? allTenantCards.length : allTenantRows.length;
    const filterResults = document.getElementById('filterResults');
    if (filterResults) {
        filterResults.textContent = `Affichage de tous les ${totalItems} tenants`;
    }

    // Mettre à jour les compteurs toutes les secondes
    updateCountdowns();
    setInterval(updateCountdowns, 1000);
    
    // Forcer le scroll horizontal au chargement
    ensureHorizontalScroll();
    
    // Réappliquer le scroll horizontal lors du redimensionnement
    window.addEventListener('resize', function() {
        setTimeout(ensureHorizontalScroll, 200);
    });
    
    // Mettre à jour l'état initial du bouton toggle
    updateToggleButtonState();
});

// NOUVELLE FONCTION: Mettre à jour l'état du bouton toggle
function updateToggleButtonState() {
    const toggleBtn = document.getElementById('toggleBtn');
    const toggleText = document.getElementById('toggleText');
    const toggleIcon = toggleBtn.querySelector('i');
    
    if (!toggleBtn || !toggleText || !toggleIcon) return;
    
    let allExpanded = false;
    if (isMobileView()) {
        const visibleCards = document.querySelectorAll('.tenant-card:not([style*="display: none"])');
        const expandedCards = document.querySelectorAll('.tenant-card:not([style*="display: none"]) .projects-list.show');
        allExpanded = visibleCards.length > 0 && expandedCards.length === visibleCards.length;
    } else {
        // Mode desktop - vérifier s'il y a des sections de projets développées
        const expandedSections = document.querySelectorAll('.projects-collapse.show');
        allExpanded = expandedSections.length > 0;
    }
    
    if (allExpanded) {
        toggleText.textContent = 'Tout réduire';
        toggleIcon.className = 'fas fa-compress-arrows-alt me-1';
    } else {
        toggleText.textContent = 'Tout développer';
        toggleIcon.className = 'fas fa-expand-arrows-alt me-1';
    }
}

// ===== RECHERCHE AVANCÉE =====

// Fonction pour basculer entre les onglets de recherche
function switchSearchTab(tabName) {
    // Masquer tous les onglets
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Désactiver tous les boutons d'onglet
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Afficher l'onglet sélectionné
    document.getElementById(tabName + 'Search').classList.add('active');
    
    // Activer le bouton correspondant
    document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
    
    // Réinitialiser la recherche si on passe à l'onglet simple
    if (tabName === 'basic') {
        clearAdvancedSearch();
        filterTenants(); // Réappliquer la recherche simple
    }
}

// Fonction pour effectuer la recherche avancée
function performAdvancedSearch() {
    const filters = collectAdvancedFilters();
    const results = filterProjectsAdvanced(filters);
    
    // Afficher les résultats
    displayAdvancedSearchResults(results, filters);
    
    // Appliquer les filtres à l'affichage
    applyAdvancedFilters(results);
    
    // Mettre à jour la pagination
    if (currentDisplayLimit !== 'all') {
        currentPage = 1;
        initializePagination();
    }
    
    // Mettre à jour l'état du bouton toggle
    updateToggleButtonState();
}

// Fonction pour collecter tous les filtres avancés
function collectAdvancedFilters() {
    return {
        tenant: document.getElementById('searchTenant').value.toLowerCase().trim(),
        project: document.getElementById('searchProject').value.toLowerCase().trim(),
        gitStatus: document.getElementById('searchGitStatus').value,
        subscriptionStatus: document.getElementById('searchSubscriptionStatus').value,
        expirationDate: document.getElementById('searchExpirationDate').value,
        lastUpdate: document.getElementById('searchLastUpdate').value
    };
}

// Fonction pour filtrer les projets selon les critères avancés
function filterProjectsAdvanced(filters) {
    let filteredProjects = [];
    
    // Parcourir tous les projets
    allTenantRows.forEach(tenantRow => {
        const tenantId = tenantRow.getAttribute('data-tenant-id');
        const projectsSection = document.getElementById('projects-' + tenantId);
        
        if (projectsSection) {
            const projectRows = projectsSection.querySelectorAll('tr');
            
            projectRows.forEach(projectRow => {
                if (projectRow.classList.contains('project-row')) return; // Ignorer la ligne d'en-tête
                
                const project = extractProjectData(projectRow);
                if (matchesAdvancedFilters(project, filters)) {
                    filteredProjects.push({
                        tenantRow: tenantRow,
                        projectRow: projectRow,
                        project: project
                    });
                }
            });
        }
    });
    
    return filteredProjects;
}

// Fonction pour extraire les données d'un projet depuis le DOM
function extractProjectData(projectRow) {
    const cells = projectRow.querySelectorAll('td');
    
    return {
        nom_projet: cells[0]?.querySelector('.status-badge')?.textContent || '',
        tenant_name: getTenantNameFromProject(projectRow),
        tenant_email: getTenantEmailFromProject(projectRow),
        project_subscription_expire_at: getSubscriptionExpiration(projectRow),
        created_at: getCreatedDate(projectRow),
        mise_a_jour_at: getLastUpdateDate(projectRow),
        has_git_info: hasGitInfo(projectRow),
        is_up_to_date: isGitUpToDate(projectRow),
        local_commit_hash: getLocalCommitHash(projectRow),
        remote_commit_hash: getRemoteCommitHash(projectRow)
    };
}

// Fonctions utilitaires pour extraire les données
function getTenantNameFromProject(projectRow) {
    const tenantRow = projectRow.closest('tbody').previousElementSibling;
    return tenantRow?.querySelector('strong')?.textContent || '';
}

function getTenantEmailFromProject(projectRow) {
    const tenantRow = projectRow.closest('tbody').previousElementSibling;
    return tenantRow?.querySelector('.email-compact')?.textContent || '';
}

function getSubscriptionExpiration(projectRow) {
    const badge = projectRow.querySelector('.subscription-badge');
    if (!badge || badge.classList.contains('subscription-never')) return null;
    
    // Extraire la date du badge (format: dd/mm/yyyy)
    const dateText = badge.textContent.match(/\d{2}\/\d{2}\/\d{4}/);
    if (dateText) {
        const [day, month, year] = dateText[0].split('/');
        return new Date(year, month - 1, day);
    }
    return null;
}

function getCreatedDate(projectRow) {
    const dateText = projectRow.querySelector('.date-compact')?.textContent;
    if (dateText) {
        const [date, time] = dateText.split(' ');
        const [day, month, year] = date.split('/');
        const [hour, minute] = time.split(':');
        return new Date(year, month - 1, day, hour, minute);
    }
    return null;
}

function getLastUpdateDate(projectRow) {
    const badge = projectRow.querySelector('.date-badge');
    if (badge && !badge.classList.contains('never')) {
        const dateText = badge.textContent.match(/\d{2}\/\d{2}\/\d{4}/);
        if (dateText) {
            const [day, month, year] = dateText[0].split('/');
            return new Date(year, month - 1, day);
        }
    }
    return null;
}

function hasGitInfo(projectRow) {
    const badge = projectRow.querySelector('.git-badge');
    return badge && !badge.classList.contains('git-no-info');
}

function isGitUpToDate(projectRow) {
    const badge = projectRow.querySelector('.git-badge');
    return badge && badge.classList.contains('git-up-to-date');
}

function getLocalCommitHash(projectRow) {
    const hashText = projectRow.querySelector('.date-compact')?.textContent;
    if (hashText && hashText.includes('Local:')) {
        return hashText.split('Local:')[1]?.trim() || '';
    }
    return '';
}

function getRemoteCommitHash(projectRow) {
    const hashText = projectRow.querySelector('.date-compact')?.textContent;
    if (hashText && hashText.includes('Distant:')) {
        return hashText.split('Distant:')[1]?.trim() || '';
    }
    return '';
}

// Fonction pour vérifier si un projet correspond aux filtres
function matchesAdvancedFilters(project, filters) {
    // Filtre par tenant
    if (filters.tenant && !project.tenant_name.toLowerCase().includes(filters.tenant) && 
        !project.tenant_email.toLowerCase().includes(filters.tenant)) {
        return false;
    }
    
    // Filtre par projet
    if (filters.project && !project.nom_projet.toLowerCase().includes(filters.project)) {
        return false;
    }
    
    // Filtre par statut Git
    if (filters.gitStatus) {
        if (filters.gitStatus === 'up-to-date' && !project.is_up_to_date) return false;
        if (filters.gitStatus === 'behind' && project.is_up_to_date) return false;
        if (filters.gitStatus === 'no-info' && project.has_git_info) return false;
    }
    
    // Filtre par statut d'abonnement
    if (filters.subscriptionStatus) {
        const subscriptionStatus = getSubscriptionStatus(project.project_subscription_expire_at);
        if (filters.subscriptionStatus !== subscriptionStatus) return false;
    }
    
    // Filtre par date d'expiration
    if (filters.expirationDate) {
        if (!matchesExpirationFilter(project.project_subscription_expire_at, filters.expirationDate)) {
            return false;
        }
    }
    
    // Filtre par dernière mise à jour
    if (filters.lastUpdate) {
        if (!matchesLastUpdateFilter(project.mise_a_jour_at, filters.lastUpdate)) {
            return false;
        }
    }
    
    return true;
}

// Fonction pour déterminer le statut d'abonnement
function getSubscriptionStatus(expirationDate) {
    if (!expirationDate) return 'never';
    
    const now = new Date();
    const expiration = new Date(expirationDate);
    const daysLeft = Math.ceil((expiration - now) / (1000 * 60 * 60 * 24));
    
    if (expiration < now) return 'expired';
    if (daysLeft <= 7) return 'warning';
    return 'valid';
}

// Fonction pour vérifier le filtre d'expiration
function matchesExpirationFilter(expirationDate, filter) {
    if (!expirationDate) return filter === 'never';
    
    const now = new Date();
    const expiration = new Date(expirationDate);
    const daysLeft = Math.ceil((expiration - now) / (1000 * 60 * 60 * 24));
    
    switch (filter) {
        case 'today':
            return daysLeft === 0;
        case 'week':
            return daysLeft >= 0 && daysLeft <= 7;
        case 'month':
            return daysLeft >= 0 && daysLeft <= 30;
        case 'expired':
            return daysLeft < 0;
        default:
            return true;
    }
}

// Fonction pour vérifier le filtre de dernière mise à jour
function matchesLastUpdateFilter(lastUpdateDate, filter) {
    if (!lastUpdateDate) return filter === 'never';
    
    const now = new Date();
    const lastUpdate = new Date(lastUpdateDate);
    const daysAgo = Math.ceil((now - lastUpdate) / (1000 * 60 * 60 * 24));
    
    switch (filter) {
        case 'today':
            return daysAgo === 0;
        case 'week':
            return daysAgo >= 0 && daysAgo <= 7;
        case 'month':
            return daysAgo >= 0 && daysAgo <= 30;
        case 'never':
            return false;
        default:
            return true;
    }
}

// Fonction pour afficher les résultats de la recherche avancée
function displayAdvancedSearchResults(results, filters) {
    const resultsContainer = document.getElementById('advancedSearchResults');
    const resultsText = document.getElementById('advancedFilterResults');
    
    if (results.length === 0) {
        resultsText.textContent = 'Aucun projet trouvé avec ces critères';
        resultsContainer.style.display = 'block';
        return;
    }
    
    // Compter les tenants uniques
    const uniqueTenants = new Set(results.map(r => r.project.tenant_name));
    
    resultsText.textContent = `${results.length} projet(s) trouvé(s) dans ${uniqueTenants.size} tenant(s)`;
    resultsContainer.style.display = 'block';
}

// Fonction pour appliquer les filtres avancés à l'affichage
function applyAdvancedFilters(filteredResults) {
    // Masquer tous les tenants et projets
    allTenantRows.forEach(row => {
        row.style.display = 'none';
        const tenantId = row.getAttribute('data-tenant-id');
        const projectsSection = document.getElementById('projects-' + tenantId);
        if (projectsSection) projectsSection.style.display = 'none';
    });
    
    // Afficher seulement les projets filtrés
    filteredResults.forEach(result => {
        result.tenantRow.style.display = '';
        const tenantId = result.tenantRow.getAttribute('data-tenant-id');
        const projectsSection = document.getElementById('projects-' + tenantId);
        if (projectsSection) projectsSection.style.display = '';
    });
    
    // Mettre à jour les informations d'affichage
    updateDisplayInfo();
}

// Fonction pour effacer la recherche avancée
function clearAdvancedSearch() {
    // Réinitialiser tous les champs
    document.getElementById('searchTenant').value = '';
    document.getElementById('searchProject').value = '';
    document.getElementById('searchGitStatus').value = '';
    document.getElementById('searchSubscriptionStatus').value = '';
    document.getElementById('searchExpirationDate').value = '';
    document.getElementById('searchLastUpdate').value = '';
    
    // Masquer les résultats
    document.getElementById('advancedSearchResults').style.display = 'none';
    
    // Réafficher tous les tenants
    allTenantRows.forEach(row => {
        row.style.display = '';
        const tenantId = row.getAttribute('data-tenant-id');
        const projectsSection = document.getElementById('projects-' + tenantId);
        if (projectsSection) projectsSection.style.display = '';
    });
    
    // Réappliquer la pagination
    applyDisplayLimit();
    updateDisplayInfo();
    
    // Mettre à jour l'état du bouton toggle
    updateToggleButtonState();
}

// Fonction pour sauvegarder un preset de recherche
function saveSearchPreset() {
    const filters = collectAdvancedFilters();
    const presetName = prompt('Nom du preset de recherche :');
    
    if (!presetName) return;
    
    // Sauvegarder dans le localStorage
    const presets = JSON.parse(localStorage.getItem('searchPresets') || '{}');
    presets[presetName] = {
        filters: filters,
        timestamp: new Date().toISOString()
    };
    
    localStorage.setItem('searchPresets', JSON.stringify(presets));
    
    // Afficher une confirmation
    alert(`Preset "${presetName}" sauvegardé avec succès !`);
}

// Fonction pour charger un preset de recherche
function loadSearchPreset(presetName) {
    const presets = JSON.parse(localStorage.getItem('searchPresets') || '{}');
    const preset = presets[presetName];
    
    if (!preset) return;
    
    // Appliquer les filtres
    document.getElementById('searchTenant').value = preset.filters.tenant || '';
    document.getElementById('searchProject').value = preset.filters.project || '';
    document.getElementById('searchGitStatus').value = preset.filters.gitStatus || '';
    document.getElementById('searchSubscriptionStatus').value = preset.filters.subscriptionStatus || '';
    document.getElementById('searchExpirationDate').value = preset.filters.expirationDate || '';
    document.getElementById('searchLastUpdate').value = preset.filters.lastUpdate || '';
    
    // Exécuter la recherche
    performAdvancedSearch();
}

// ===== NOUVELLES FONCTIONS POUR LA RECHERCHE SIMPLIFIÉE =====

// Fonction pour mettre en surbrillance les résultats de recherche
function highlightSearchResults(tenantId, searchTerm) {
    if (!searchTerm) return;
    
    // Mettre en surbrillance dans les projets du tenant
    const projectsSection = document.getElementById('projects-' + tenantId);
    if (projectsSection) {
        const projectNames = projectsSection.querySelectorAll('.project-name');
        const projectStatuses = projectsSection.querySelectorAll('.project-status');
        
        projectNames.forEach(name => {
            name.innerHTML = highlightText(name.textContent, searchTerm);
        });
        
        projectStatuses.forEach(status => {
            status.innerHTML = highlightText(status.textContent, searchTerm);
        });
    }
}

// NOUVELLE FONCTION: Mettre en surbrillance le nom d'un projet
function highlightProjectName(projectRow, searchTerm) {
    const projectNameElement = projectRow.querySelector('.status-badge');
    if (projectNameElement && !projectNameElement.innerHTML.includes('highlight')) {
        projectNameElement.innerHTML = highlightText(projectNameElement.textContent, searchTerm);
    }
}

// NOUVELLE FONCTION: Obtenir le statut d'abonnement depuis un badge
function getSubscriptionStatusFromBadge(badge) {
    if (badge.classList.contains('subscription-expired')) return 'expired';
    if (badge.classList.contains('subscription-warning')) return 'warning';
    if (badge.classList.contains('subscription-valid')) return 'valid';
    if (badge.classList.contains('subscription-never')) return 'never';
    return 'unknown';
}

// NOUVELLE FONCTION: Obtenir l'état de mise à jour depuis un badge
function getUpdateStatusFromBadge(badge) {
    if (badge.classList.contains('recent')) return 'recent';
    if (badge.classList.contains('never')) return 'never';
    
    // Analyser le texte pour déterminer l'état
    const text = badge.textContent.toLowerCase();
    if (text.includes('aujourd\'hui') || text.includes('il y a 0 jour')) return 'recent';
    if (text.includes('cette semaine') || text.includes('il y a 1 jour') || text.includes('il y a 2 jours') || text.includes('il y a 3 jours') || text.includes('il y a 4 jours') || text.includes('il y a 5 jours') || text.includes('il y a 6 jours')) return 'recent-week';
    if (text.includes('ce mois') || text.includes('il y a 1 semaine') || text.includes('il y a 2 semaines') || text.includes('il y a 3 semaines')) return 'recent-month';
    
    return 'unknown';
}

// Fonction pour mettre en surbrillance le texte
function highlightText(text, searchTerm) {
    if (!searchTerm) return text;
    const regex = new RegExp(`(${searchTerm})`, 'gi');
    return text.replace(regex, '<span class="highlight">$1</span>');
}

// Fonction pour mettre à jour les statistiques de recherche
function updateSearchStats(visibleCount, totalCount) {
    const statsElement = document.getElementById('searchStats');
    if (!statsElement) return;
    
    if (visibleCount === 0) {
        statsElement.textContent = 'Aucun résultat trouvé';
    } else if (visibleCount === totalCount) {
        statsElement.textContent = `Affichage de tous les ${visibleCount} tenants et leurs projets`;
    } else {
        statsElement.textContent = `Affichage de ${visibleCount} tenant(s) sur ${totalCount} avec projets correspondants`;
    }
}

// Fonction pour obtenir les données d'un tenant
function getTenantData(tenantId) {
    // Cette fonction doit être adaptée selon votre structure de données
    // Pour l'instant, on retourne un objet vide
    return {
        projects: []
    };
}

// Fonction pour effacer tous les filtres
function clearAllFilters() {
    document.getElementById('tenantSearch').value = '';
    document.getElementById('projectSearch').value = '';
    document.getElementById('subscriptionFilter').value = '';
    document.getElementById('updateFilter').value = '';
    
    // Réafficher tous les tenants et leurs projets
    allTenantRows.forEach(row => {
        row.style.display = '';
        const tenantId = row.getAttribute('data-tenant-id');
        const projectsSection = document.getElementById('projects-' + tenantId);
        if (projectsSection) projectsSection.style.display = '';
    });
    
    // Supprimer toutes les surbrillances
    document.querySelectorAll('.highlight').forEach(highlight => {
        const parent = highlight.parentNode;
        parent.innerHTML = parent.textContent;
    });
    
    // Mettre à jour les statistiques
    updateSearchStats(allTenantRows.length, allTenantRows.length);
    
    // Réappliquer la pagination
    applyDisplayLimit();
    updateDisplayInfo();
    
    // Mettre à jour l'état du bouton toggle
    updateToggleButtonState();
}

// Fonction pour initialiser la nouvelle recherche
function initializeNewSearch() {
    // Ajouter les écouteurs d'événements pour les nouveaux champs
    const tenantSearch = document.getElementById('tenantSearch');
    const projectSearch = document.getElementById('projectSearch');
    const subscriptionFilter = document.getElementById('subscriptionFilter');
    const updateFilter = document.getElementById('updateFilter');
    
    if (tenantSearch) {
        tenantSearch.addEventListener('input', filterTenants);
    }
    
    if (projectSearch) {
        projectSearch.addEventListener('input', filterTenants);
    }
    
    if (subscriptionFilter) {
        subscriptionFilter.addEventListener('change', filterTenants);
    }
    
    if (updateFilter) {
        updateFilter.addEventListener('change', filterTenants);
    }
    
    // Initialiser les statistiques
    updateSearchStats(allTenantRows.length, allTenantRows.length);
}

// Appeler l'initialisation quand le DOM est chargé
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser la nouvelle recherche après un délai pour s'assurer que tout est chargé
    setTimeout(initializeNewSearch, 100);
});
