<?php
global $wpdb;
$logo_id = 1;

// Requête sécurisée avec $wpdb->prepare
$logo = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}logos WHERE ID = %d",
        $logo_id
    )
);

if ($logo && !empty($logo->fichier)) {
    // home_url() est utilisé ici si le champ "fichier" contient un chemin relatif
    $url_logo_header = home_url($logo->fichier);
} else {
    // Remplacer '' par un chemin d'image par défaut (ex : 'assets/default.png')
    $url_logo_header = plugin_dir_url(__FILE__) . '';
}
?>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>    
<!-- HEADER OPTIMISÉ - MULHOUSE WATER-POLO -->
<header class="site-header">
    <!-- Barre principale avec logo et navigation -->
    <div class="main-header">
        <div class="container">
            <div class="header-content">
                <div class="logo-container">
                    <div class="logo-wrapper">
                        <img src="<?= $url_logo_header ?>" class="club-logo" alt="Mulhouse Water-Polo">
                    </div>
                    <div class="site-title">
                        <h1>MULHOUSE WATER-POLO</h1>
                        <p class="slogan"><?= SLOGANS ?></p>
                    </div>
                </div>
                
                <!-- Sélecteur de tournoi avec nom du tournoi actuel -->
                <div class="tournament-selector">
                    <div class="tournament-display" id="tournamentDisplay">
                        <span class="tournament-name" id="tournamentName"><?=TOURNOI?></span>
                        <span class="dropdown-arrow">▼</span>
                    </div>
                    <div class="tournament-dropdown" id="tournamentDropdown">
                        <div class="dropdown-content">
                            <div class="tournament-list" id="tournamentList"></div>
                        </div>
                    </div>
                </div>
                
                <nav class="main-nav">
                    <?php
                    $tournoi_id = get_query_var('id_resource');
                    if (empty($tournoi_id)) {
                        $tournoi_id = isset($_GET['id_tournoi']) ? intval($_GET['id_tournoi']) : null;
                    }
                    
                    $current_url = $_SERVER['REQUEST_URI'];
                    $is_tournament_page = (strpos($current_url, 'home-division') !== false || strpos($current_url, 'programme') !== false);
                    ?>
                    
                    <ul class="nav-links">
                        <li class="nav-item"><a href="<?= $breadcrumbs['tournois']['link'] ?>" id="home" class="nav-link tournament-link"><?= HOME ?></a></li>
                    </ul>
                </nav>
                
                <div class="header-right">
                    <!-- Toujours visible, que ce soit en desktop ou mobile -->
                    <div class="lang-switch-container">
                        <?php require_once plugin_dir_path(__FILE__) . 'switch-lang.php'; ?>
                    </div>
                    
                    <button id="mobile-menu-toggle" class="mobile-menu-btn" aria-label="Menu">
                        <span class="menu-label">MENU</span>
                        <span class="hamburger-icon"><span></span></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Indicateur de défilement -->
    <div class="scroll-progress-container">
        <div class="scroll-progress-bar" id="scrollProgressBar"></div>
    </div>
</header>

<script>

const ajaxurl = '<?= admin_url('admin-ajax.php', 'relative') ?>';

// Configuration et constantes
const HEADER_CONFIG = {
    STORAGE_KEYS: {
        SELECTED_TOURNOI: 'selected_tournoi_id',
        TOURNOI_DATA: 'tournoi_data'
    },
    SELECTORS: {
        navLinksContainer: '.nav-links',
        tournamentSelector: '.tournament-selector',
        tournamentDisplay: '#tournamentDisplay',
        tournamentDropdown: '#tournamentDropdown',
        tournamentName: '#tournamentName',
        tournamentList: '#tournamentList',
        dropdownLoading: '#dropdownLoading',
        mobileMenuToggle: '#mobile-menu-toggle',
        scrollProgressBar: '#scrollProgressBar',
        siteHeader: '.site-header'
    },
    CLASSES: {
        show: 'show',
        active: 'active',
        dynamicTournamentItem: 'dynamic-tournament-item',
        headerHidden: 'header-hidden'
    },
    BREAKPOINTS: {
        mobile: 768,
        small: 480
    }
};

// État global du header
let headerState = {
    currentTournoiId: null,
    tournoiData: [],
    isDropdownOpen: false,
    isMobileMenuOpen: false,
    isLoading: false,
    initialized: false
};

// Gestion des erreurs
const HeaderErrorHandler = {
    log(context, error, data = null) {
        console.error(`[Header ${context}]:`, error, data ? data : '');
    },
    
    handleAjaxError(xhr, status, error, context) {
        this.log(context, `AJAX Error - Status: ${status}, Error: ${error}`);
        return `Erreur lors du ${context}`;
    }
};

// Service de stockage sécurisé
const HeaderStorageService = {
    set(key, value) {
        try {
            if (value !== null && value !== undefined) {
                const valueToStore = typeof value === 'object' ? JSON.stringify(value) : value.toString();
                sessionStorage.setItem(key, valueToStore);
                return true;
            }
        } catch (e) {
            HeaderErrorHandler.log('Storage Set', e, { key, value });
        }
        return false;
    },
    
    get(key, parseJSON = false) {
        try {
            const value = sessionStorage.getItem(key);
            if (value === null) return null;
            return parseJSON ? JSON.parse(value) : value;
        } catch (e) {
            HeaderErrorHandler.log('Storage Get', e, { key });
            return null;
        }
    },
    
    remove(key) {
        try {
            sessionStorage.removeItem(key);
            return true;
        } catch (e) {
            HeaderErrorHandler.log('Storage Remove', e, { key });
            return false;
        }
    },
    
    clear() {
        try {
            Object.values(HEADER_CONFIG.STORAGE_KEYS).forEach(key => {
                this.remove(key);
            });
            return true;
        } catch (e) {
            HeaderErrorHandler.log('Storage Clear', e);
            return false;
        }
    }
};

// Service de gestion des URLs
const HeaderUrlService = {
    getTournoiIdFromUrl() {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const tournoiId = urlParams.get('id_tournoi') || urlParams.get('tournoi_id');
            return tournoiId ? parseInt(tournoiId) : null;
        } catch (e) {
            HeaderErrorHandler.log('URL Parse', e);
            return null;
        }
    },
    
    updateUrlWithTournoi(tournoiId, shouldReload = false) {
        try {
            const url = new URL(window.location);
            
            if (tournoiId) {
                url.searchParams.set('id_tournoi', tournoiId);
                url.searchParams.delete('tournoi_id');
            } else {
                url.searchParams.delete('id_tournoi');
                url.searchParams.delete('tournoi_id');
            }
            
            if (shouldReload) {
                window.location.href = url.toString();
            } else {
                window.history.replaceState({}, '', url);
            }
            return true;
        } catch (e) {
            HeaderErrorHandler.log('URL Update', e, { tournoiId });
            return false;
        }
    },
    
    reloadCurrentPageWithTournoi(tournoiId) {
        try {
            const url = new URL(window.location);
            
            if (tournoiId) {
                url.searchParams.set('id_tournoi', tournoiId);
                url.searchParams.delete('tournoi_id');
            } else {
                url.searchParams.delete('id_tournoi');
                url.searchParams.delete('tournoi_id');
            }

            
            window.location.href = url.toString();
            return true;
        } catch (e) {
            HeaderErrorHandler.log('Page Reload', e, { tournoiId });
            return false;
        }
    },
    
    isOnTournamentPage() {
        const path = window.location.pathname;
        const tournamentPages = [
            'tournois',
            'home-division',
            'programme',
            'equipes',
            'poules',
            'playoffs',
            'classement'
        ];
        return tournamentPages.some(page => path.includes(page));
    },
    
    isOnHomePage() {
        const path = window.location.pathname;
        return path === '/' || path.includes('tournois');
    }
};

// Service AJAX pour les tournois  
const HeaderTournoiService = {
    loadTournois() {
        return new Promise((resolve, reject) => {
            if (typeof $ === 'undefined') {
                reject(new Error('jQuery non disponible'));
                return;
            }
            
            if (typeof ajaxurl === 'undefined') {
                reject(new Error('URL AJAX non définie'));
                return;
            }
            
            headerState.isLoading = true;
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: { action: 'get_tournois_list' },
                timeout: 10000,
                success: (response) => {
                    headerState.isLoading = false;
                    try {
                        if (response && response.success && Array.isArray(response.data)) {
                            headerState.tournoiData = response.data;
                            HeaderStorageService.set(HEADER_CONFIG.STORAGE_KEYS.TOURNOI_DATA, response.data);
                            resolve(response.data);
                        } else {
                            reject(new Error(response?.data?.message || 'Réponse invalide du serveur'));
                        }
                    } catch (e) {
                        reject(new Error('Erreur de traitement de la réponse'));
                    }
                },
                error: (xhr, status, error) => {
                    headerState.isLoading = false;
                    reject(new Error(HeaderErrorHandler.handleAjaxError(xhr, status, error, 'chargement des tournois')));
                }
            });
        });
    },
    
    findTournoiById(id) {
        return headerState.tournoiData.find(t => t.id == id) || null;
    },
    
    loadCachedTournois() {
        const cached = HeaderStorageService.get(HEADER_CONFIG.STORAGE_KEYS.TOURNOI_DATA, true);
        if (cached && Array.isArray(cached)) {
            headerState.tournoiData = cached;
            return true;
        }
        return false;
    }
};

// Gestionnaire du dropdown des tournois
const HeaderDropdownManager = {
    elements: {},
    
    init() {
        this.cacheElements();
        this.bindEvents();
        this.loadCachedData();
    },
    
    cacheElements() {
        Object.keys(HEADER_CONFIG.SELECTORS).forEach(key => {
            const selector = HEADER_CONFIG.SELECTORS[key];
            this.elements[key] = document.querySelector(selector);
        });
    },
    
    loadCachedData() {
        HeaderTournoiService.loadCachedTournois();
    },
    
    bindEvents() {
        if (this.elements.tournamentDisplay) {
            this.elements.tournamentDisplay.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.toggle();
            });
        }
        
        // Fermeture en cliquant à l'extérieur
        document.addEventListener('click', (e) => {
            if (this.elements.tournamentSelector && 
                !this.elements.tournamentSelector.contains(e.target) && 
                headerState.isDropdownOpen) {
                this.close();
            }
        });
        
        // Fermeture avec Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && headerState.isDropdownOpen) {
                this.close();
            }
        });
    },
    
    toggle() {
        headerState.isDropdownOpen ? this.close() : this.open();
    },
    
    open() {
        if (headerState.isLoading) return;
        
        headerState.isDropdownOpen = true;
        this.elements.tournamentDropdown?.classList.add(HEADER_CONFIG.CLASSES.show);
        this.elements.tournamentDisplay?.classList.add(HEADER_CONFIG.CLASSES.active);
        
        if (headerState.tournoiData.length === 0) {
            this.loadTournoisForDropdown();
        } else {
            this.renderTournois();
        }
    },
    
    close() {
        headerState.isDropdownOpen = false;
        this.elements.tournamentDropdown?.classList.remove(HEADER_CONFIG.CLASSES.show);
        this.elements.tournamentDisplay?.classList.remove(HEADER_CONFIG.CLASSES.active);
    },
    
    async loadTournoisForDropdown() {
        this.showLoading();
        
        try {
            await HeaderTournoiService.loadTournois();
            this.renderTournois();
        } catch (error) {
            this.showError('Erreur lors du chargement des tournois');
            HeaderErrorHandler.log('Dropdown Load', error);
        } finally {
            this.hideLoading();
        }
    },
    
    renderTournois() {
        if (!this.elements.tournamentList || !Array.isArray(headerState.tournoiData)) {
            return;
        }
        
        if (headerState.tournoiData.length === 0) {
            this.elements.tournamentList.innerHTML = '<div class="no-tournaments">Aucun tournoi disponible</div>';
            return;
        }
        
        const html = headerState.tournoiData.map(tournoi => `
            <div class="tournament-item ${tournoi.id == headerState.currentTournoiId ? HEADER_CONFIG.CLASSES.active : ''}" 
                 data-id="${tournoi.id}" 
                 data-name="${this.escapeHtml(tournoi.nom)}">
                <span class="tournament-item-name">${this.escapeHtml(tournoi.nom)}</span>
                <span class="tournament-item-date">${this.escapeHtml(tournoi.date || '')}</span>
            </div>
        `).join('');
        
        this.elements.tournamentList.innerHTML = html;
        
        // Ajouter les événements de clic
        this.elements.tournamentList.querySelectorAll('.tournament-item').forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const id = parseInt(item.dataset.id);
                const name = item.dataset.name;
                
                if (!isNaN(id)) {
                    HeaderNavigationManager.changeTournoi(id, name);
                    this.close();
                }
            });
        });
    },
    
    updateDisplayName(tournoiId) {
        if (!this.elements.tournamentName) return;
        
        if (!tournoiId) {
            this.elements.tournamentName.textContent = '<?=TOURNOI?>';
            return;
        }
        
        const tournoi = HeaderTournoiService.findTournoiById(tournoiId);
        if (tournoi) {
            this.elements.tournamentName.textContent = tournoi.nom;
        } else {
            this.elements.tournamentName.textContent = `Tournoi ${tournoiId}`;
            // Charger les tournois si pas encore fait
            if (headerState.tournoiData.length === 0) {
                HeaderTournoiService.loadTournois()
                    .then(() => this.updateDisplayName(tournoiId))
                    .catch(error => HeaderErrorHandler.log('Display Name Update', error));
            }
        }
    },
    
    showLoading() {
        if (this.elements.tournamentList) {
            this.elements.tournamentList.innerHTML = '<div class="loading-tournaments">Chargement...</div>';
        }
    },
    
    hideLoading() {
        // Le hideLoading sera géré par renderTournois() ou showError()
    },
    
    showError(message) {
        if (this.elements.tournamentList) {
            this.elements.tournamentList.innerHTML = `<div class="no-tournaments">${this.escapeHtml(message)}</div>`;
        }
    },
    
    escapeHtml(text) {
        if (typeof text !== 'string') return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    },
    
    handleResize() {
        if (window.innerWidth <= HEADER_CONFIG.BREAKPOINTS.small && headerState.isDropdownOpen) {
            this.close();
        }
    }
};

// Gestionnaire de la navigation dynamique
const HeaderNavigationManager = {
    elements: {},
    
    init() {
        this.elements.navLinksContainer = document.querySelector(HEADER_CONFIG.SELECTORS.navLinksContainer);
    },
    
    selectTournoi(tournoiId, tournoiName) {
        const parsedId = this.validateTournoiId(tournoiId);
        if (!parsedId) return false;
        
        // Stocker la sélection
        HeaderStorageService.set(HEADER_CONFIG.STORAGE_KEYS.SELECTED_TOURNOI, parsedId);
        headerState.currentTournoiId = parsedId;
        
        const isOnTournamentPage = HeaderUrlService.isOnTournamentPage();
        const hasTournoiParam = new URLSearchParams(window.location.search).has('id_tournoi');
    
        if (isOnTournamentPage || hasTournoiParam) {
            HeaderUrlService.reloadCurrentPageWithTournoi(parsedId);
        } else {
            this.updateUIForTournoi(parsedId, tournoiName);
        }
        
        return true;
    },
    
    changeTournoi(newTournoiId, newTournoiName) {
        const parsedId = this.validateTournoiId(newTournoiId);
        if (!parsedId) return false;
        
        if (parsedId === headerState.currentTournoiId) {
            return true; // Déjà sélectionné
        }
        
        // Stocker la nouvelle sélection
        HeaderStorageService.set(HEADER_CONFIG.STORAGE_KEYS.SELECTED_TOURNOI, parsedId);
        headerState.currentTournoiId = parsedId;
        
        const isOnHomePage = HeaderUrlService.isOnHomePage();

        if (isOnHomePage) {
            this.updateUIForTournoi(parsedId, newTournoiName);
        } else {
            HeaderUrlService.reloadCurrentPageWithTournoi(parsedId);
        }
        
        return true;
    },
    
    validateTournoiId(tournoiId) {
        if (!tournoiId || isNaN(parseInt(tournoiId))) {
            HeaderErrorHandler.log('Validate Tournoi ID', 'ID de tournoi invalide', { tournoiId });
            return null;
        }
        return parseInt(tournoiId);
    },
    
    updateUIForTournoi(tournoiId, tournoiName) {
        HeaderDropdownManager.updateDisplayName(tournoiId);
        this.updateNavigationLinks(tournoiId);
        HeaderUrlService.updateUrlWithTournoi(tournoiId, false);
        
        // Déclencher l'événement pour synchronisation
        this.dispatchTournoiEvent('tournoiSelected', { tournoiId, tournoiName });
    },
    
    updateNavigationLinks(tournoiId) {
        if (!this.elements.navLinksContainer || !tournoiId) return;
        
        this.clearDynamicLinks();
        
        const navigationLinks = [
            { text: '<?=EQUIPE?>', href: `/home-division/equipes?id_tournoi=${tournoiId}` },
            { text: '<?=PROGRAMME?>', href: `/home-division/programme?id_tournoi=${tournoiId}` },
            { text: '<?=POULES?>', href: `/home-division/poules?id_tournoi=${tournoiId}` },
            { text: '<?=PLAYOFFS?>', href: `/home-division/playoffs?id_tournoi=${tournoiId}` },
            { text: '<?=CLASSEMENT?>', href: `/home-division/classement-final?id_tournoi=${tournoiId}` }
        ];
        
        const fragment = document.createDocumentFragment();
        
        navigationLinks.forEach(link => {
            const li = document.createElement('li');
            li.className = `nav-item ${HEADER_CONFIG.CLASSES.dynamicTournamentItem}`;
            li.innerHTML = `<a href="${link.href}" class="nav-link tournament-link">${link.text}</a>`;
            fragment.appendChild(li);
        });
        
        this.elements.navLinksContainer.appendChild(fragment);
    },
    
    clearDynamicLinks() {
        if (!this.elements.navLinksContainer) return;
        
        const dynamicLinks = this.elements.navLinksContainer.querySelectorAll(`.${HEADER_CONFIG.CLASSES.dynamicTournamentItem}`);
        dynamicLinks.forEach(link => link.remove());
    },
    
    clearTournamentNavigation() {
        this.clearDynamicLinks();
        headerState.currentTournoiId = null;
        HeaderDropdownManager.updateDisplayName(null);
        HeaderStorageService.clear();
        HeaderUrlService.updateUrlWithTournoi(null);
        this.dispatchTournoiEvent('tournoiDeselected');
    },
    
    dispatchTournoiEvent(eventName, detail = null) {
        try {
            const event = new CustomEvent(eventName, detail ? { detail } : undefined);
            window.dispatchEvent(event);
        } catch (e) {
            HeaderErrorHandler.log('Event Dispatch', e, { eventName, detail });
        }
    }
};

// Gestionnaire du menu mobile
const HeaderMobileManager = {
    elements: {},
    
    init() {
        this.cacheElements();
        this.setupMobileLangSwitcher();
        this.bindEvents();
    },
    
    cacheElements() {
        this.elements.menuToggle = document.querySelector(HEADER_CONFIG.SELECTORS.mobileMenuToggle);
        this.elements.navLinks = document.querySelector(HEADER_CONFIG.SELECTORS.navLinksContainer);
        this.elements.langSwitchDesktop = document.querySelector('.lang-switch-container');
    },
    
    setupMobileLangSwitcher() {
        if (!this.elements.navLinks) return;
        
        const mobileLangDiv = document.createElement('div');
        mobileLangDiv.className = 'mobile-lang-switcher';
        
        const desktopLangSwitch = document.querySelector('#lang-switch');
        if (desktopLangSwitch) {
            mobileLangDiv.innerHTML = `
                <div class="lang-title"><?=LANGUE?></div>
                ${desktopLangSwitch.outerHTML}
            `;
            this.elements.navLinks.appendChild(mobileLangDiv);
        }
    },
    
    bindEvents() {
        if (this.elements.menuToggle) {
            this.elements.menuToggle.addEventListener('click', (e) => {
                e.preventDefault();
                this.toggle();
            });
        }
        
        // Fermeture en cliquant à l'extérieur
        document.addEventListener('click', (e) => {
            if (headerState.isMobileMenuOpen && 
                this.elements.navLinks && 
                this.elements.menuToggle &&
                !this.elements.navLinks.contains(e.target) && 
                !this.elements.menuToggle.contains(e.target)) {
                this.close();
            }
        });
        
        // Fermeture avec Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && headerState.isMobileMenuOpen) {
                this.close();
            }
        });
        
        // Fermeture automatique lors du clic sur un lien de langue
        this.elements.navLinks?.addEventListener('click', (e) => {
            const langLink = e.target.closest('.mobile-lang-switcher a');
            if (langLink) {
                setTimeout(() => this.close(), 100);
            }
        });
        
        // Gestion du redimensionnement
        window.addEventListener('resize', () => this.handleResize());
    },
    
    toggle() {
        headerState.isMobileMenuOpen ? this.close() : this.open();
    },
    
    open() {
        headerState.isMobileMenuOpen = true;
        this.elements.menuToggle?.classList.add(HEADER_CONFIG.CLASSES.active);
        this.elements.navLinks?.classList.add(HEADER_CONFIG.CLASSES.show);
        document.body.style.overflow = 'hidden';
    },
    
    close() {
        headerState.isMobileMenuOpen = false;
        this.elements.menuToggle?.classList.remove(HEADER_CONFIG.CLASSES.active);
        this.elements.navLinks?.classList.remove(HEADER_CONFIG.CLASSES.show);
        document.body.style.overflow = '';
    },
    
    handleResize() {
        if (window.innerWidth > HEADER_CONFIG.BREAKPOINTS.mobile && headerState.isMobileMenuOpen) {
            this.close();
        }
    }
};

// Gestionnaire du scroll et de la barre de progression
const HeaderScrollManager = {
    elements: {},
    lastScrollTop: 0,
    ticking: false,
    
    init() {
        this.elements.progressBar = document.querySelector(HEADER_CONFIG.SELECTORS.scrollProgressBar);
        this.elements.header = document.querySelector(HEADER_CONFIG.SELECTORS.siteHeader);
        
        if (this.elements.progressBar || this.elements.header) {
            this.bindEvents();
        }
    },
    
    bindEvents() {
        window.addEventListener('scroll', () => {
            if (!this.ticking) {
                requestAnimationFrame(() => {
                    this.handleScroll();
                    this.ticking = false;
                });
                this.ticking = true;
            }
        });
    },
    
    handleScroll() {
        const currentScroll = window.pageYOffset || document.documentElement.scrollTop;
        
        this.updateProgress(currentScroll);
        this.handleHeaderVisibility(currentScroll);
        
        this.lastScrollTop = currentScroll;
    },
    
    updateProgress(scrollTop) {
        if (!this.elements.progressBar) return;
        
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const scrollPercent = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
        
        this.elements.progressBar.style.width = `${Math.min(100, Math.max(0, scrollPercent))}%`;
    },
    
    handleHeaderVisibility(currentScroll) {
        if (!this.elements.header) return;
        
        const scrollThreshold = 80;
        
        if (currentScroll > this.lastScrollTop && currentScroll > scrollThreshold) {
            this.elements.header.classList.add(HEADER_CONFIG.CLASSES.headerHidden);
        } else {
            this.elements.header.classList.remove(HEADER_CONFIG.CLASSES.headerHidden);
        }
        
        if (currentScroll === 0) {
            this.elements.header.classList.remove(HEADER_CONFIG.CLASSES.headerHidden);
        }
    }
};

// Gestionnaire principal du header
const HeaderManager = {
    async init() {
        if (headerState.initialized) return;
        
        try {
            // Initialiser tous les composants
            HeaderDropdownManager.init();
            HeaderNavigationManager.init();
            HeaderMobileManager.init();
            HeaderScrollManager.init();

            // Initialiser l'état du tournoi
            await this.initializeTournoiState();
            
            // Écouter les événements personnalisés
            this.bindCustomEvents();
            
            headerState.initialized = true;
            
        } catch (e) {
            HeaderErrorHandler.log('Initialization', e);
        }
    },
    
    async initializeTournoiState() {
        const urlTournoiId = HeaderUrlService.getTournoiIdFromUrl();
        const storedTournoiId = HeaderStorageService.get(HEADER_CONFIG.STORAGE_KEYS.SELECTED_TOURNOI);
        const selectedTournoiId = urlTournoiId || (storedTournoiId ? parseInt(storedTournoiId) : null);
        
        if (selectedTournoiId && !isNaN(selectedTournoiId)) {
            headerState.currentTournoiId = selectedTournoiId;
            HeaderStorageService.set(HEADER_CONFIG.STORAGE_KEYS.SELECTED_TOURNOI, selectedTournoiId);
            HeaderNavigationManager.updateNavigationLinks(selectedTournoiId);
            HeaderDropdownManager.updateDisplayName(selectedTournoiId);
        }
    },
    
    bindCustomEvents() {
        // Événements de synchronisation avec d'autres pages
        const events = [
            'tournoiSelected',
            'tournoiDeselected', 
            'homeTournoiChanged'
        ];
        
        events.forEach(eventName => {
            window.addEventListener(eventName, (e) => {
                this.handleCustomEvent(eventName, e.detail);
            });
        });
    },
    
    handleCustomEvent(eventName, detail) {
        switch (eventName) {
            case 'tournoiSelected':
            case 'homeTournoiChanged':
                if (detail?.tournoiId) {
                    headerState.currentTournoiId = detail.tournoiId;
                    HeaderNavigationManager.updateNavigationLinks(detail.tournoiId);
                    HeaderDropdownManager.updateDisplayName(detail.tournoiId);
                    HeaderStorageService.set(HEADER_CONFIG.STORAGE_KEYS.SELECTED_TOURNOI, detail.tournoiId);
                }
                break;
            case 'tournoiDeselected':
                HeaderNavigationManager.clearTournamentNavigation();
                break;
        }
    }
};

// API publique pour compatibilité
const HeaderAPI = {
    selectTournoi: (tournoiId, tournoiName) => HeaderNavigationManager.selectTournoi(tournoiId, tournoiName),
    changeTournoi: (tournoiId, tournoiName) => HeaderNavigationManager.changeTournoi(tournoiId, tournoiName),
    clearTournamentNavigation: () => HeaderNavigationManager.clearTournamentNavigation(),
    getTournoiSelectionne: () => headerState.currentTournoiId || HeaderStorageService.get(HEADER_CONFIG.STORAGE_KEYS.SELECTED_TOURNOI),
    isOnTournamentPage: () => HeaderUrlService.isOnTournamentPage(),
    syncWithHome: (tournoiId) => {
        if (tournoiId && !isNaN(parseInt(tournoiId))) {
            const parsedId = parseInt(tournoiId);
            headerState.currentTournoiId = parsedId;
            HeaderDropdownManager.updateDisplayName(parsedId);
            HeaderNavigationManager.updateNavigationLinks(parsedId);
            HeaderStorageService.set(HEADER_CONFIG.STORAGE_KEYS.SELECTED_TOURNOI, parsedId);
        }
    }
};

// Exposer l'API publique
Object.assign(window, {
    selectTournoi: HeaderAPI.selectTournoi,
    changeTournoi: HeaderAPI.changeTournoi,
    clearTournamentNavigation: HeaderAPI.clearTournamentNavigation,
    getTournoiSelectionne: HeaderAPI.getTournoiSelectionne,
    isOnTournamentPage: HeaderAPI.isOnTournamentPage,
    syncWithHome: HeaderAPI.syncWithHome
});

// Gestion des événements de redimensionnement globaux
window.addEventListener('resize', () => {
    HeaderDropdownManager.handleResize?.();
    HeaderMobileManager.handleResize?.();
});

// Initialisation au chargement du DOM
document.addEventListener('DOMContentLoaded', () => {
    HeaderManager.init();
});

// Initialisation supplémentaire au chargement complet de la page
window.addEventListener('load', () => {
    if (!headerState.initialized) {
        HeaderManager.init();
    }
});

</script>

<style>
.container {
    width: 100%;
    max-width: 1700px;
    margin: 0 auto;
    padding: 0 1rem;
}

/* Header principal */
.site-header {
    width: 100%;
    position: sticky;
    top: 0;
    z-index: 1000;
    background-color: #ffffff;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    will-change: transform;
}

/* Classe ajoutée dynamiquement pour masquer le header */
.site-header.header-hidden {
    transform: translateY(-100%);
}

/* Animation fluide */
@keyframes headerSlide {
    from { transform: translateY(0); }
    to { transform: translateY(-100%); }
}

/* Conteneur principal */
.main-header {
    border-bottom: 3px solid #CD0000;
    border-image: linear-gradient(to right, #CD0000, #ff4d4d) 1;
}

.header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 0;
    min-height: 80px;
    width: 100%;
    transition: all 0.3s ease;
}
.scrolled .header-content {
    min-height: 65px;
    padding: 0.5rem 0;
}

/* Logo et titre */
.logo-container {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-shrink: 0;
    transition: all 0.3s ease;
}
.logo-wrapper {
    position: relative;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
    transition: transform 0.3s ease;
    transform-origin: left center;
}
.scrolled .logo-wrapper {
    transform: scale(0.9);
}
.logo-wrapper::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.1);
    z-index: 1;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.logo-container:hover .logo-wrapper::before {
    opacity: 1;
}
.club-logo {
    width: 70px;
    height: 70px;
    object-fit: contain;
    display: block;
    transition: all 0.3s ease;
}
.scrolled .club-logo {
    width: 60px;
    height: 60px;
}
.site-title {
    display: flex;
    flex-direction: column;
    justify-content: center;
    transition: all 0.3s ease;
}
.site-title h1 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #101F8D;
    margin: 0;
    letter-spacing: 0.5px;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.05);
    transition: font-size 0.3s ease;
    position: relative;
}
.site-title h1::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 0%;
    height: 2px;
    background: linear-gradient(to right, #0099ff, #101F8D);
    transition: width 0.3s ease;
}
.logo-container:hover .site-title h1::after {
    width: 100%;
}
.scrolled .site-title h1 {
    font-size: 1.3rem;
}
.site-title .slogan {
    font-size: 0.95rem;
    color: #CD0000;
    font-weight: 400;
    margin: 0;
    font-style: italic;
    transition: font-size 0.3s ease;
}
.scrolled .site-title .slogan {
    font-size: 0.85rem;
}

/* Navigation */
.main-nav {
    flex-grow: 1;
    padding: 0 1rem;
    display: flex;
    justify-content: center;
}
.nav-links {
    display: flex;
    list-style: none;
    gap: 0.5rem;
    align-items: center;
    margin: 0;
    padding: 0;
    flex-wrap: wrap;
    justify-content: center;
    transition: all 0.3s ease;
}
.nav-item {
    position: relative;
}
.nav-link {
    color: #ffffff;
    text-decoration: none;
    font-weight: 700;
    padding: 0.4rem 0.75rem;
    display: block;
    transition: all 0.3s ease;
    border-radius: 8px;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
    overflow: hidden;
}
.tournament-link {
    background-color: #CD0000;
    box-shadow: 0 4px 8px rgba(205, 0, 0, 0.25);
}

/* Sélecteur de tournoi */
.tournament-selector {
    position: relative;
    display: flex;
    align-items: center;
    margin: 0 1rem;
    flex-shrink: 0;
}
.tournament-display {
    background: linear-gradient(135deg, #101F8D, #0066cc);
    color: white;
    padding: 0.6rem 1rem;
    border-radius: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-width: 200px;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(16, 31, 141, 0.25);
    border: 2px solid transparent;
    position: relative;
    overflow: hidden;
}
.tournament-display::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.1);
    transition: left 0.6s ease;
    z-index: 1;
}
.tournament-display:hover::before {
    left: 100%;
}
.tournament-display:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(16, 31, 141, 0.35);
    background: linear-gradient(135deg, #0d1a7a, #0052a3);
}
.tournament-display.active {
    background: linear-gradient(135deg, #0d1a7a, #0052a3);
    border-color: rgba(255, 255, 255, 0.3);
    box-shadow: 0 6px 18px rgba(16, 31, 141, 0.4);
}
.tournament-name {
    flex-grow: 1;
    text-align: left;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    position: relative;
    z-index: 2;
}
.dropdown-arrow {
    margin-left: 0.5rem;
    font-size: 0.8rem;
    transition: transform 0.3s ease;
    position: relative;
    z-index: 2;
}
.tournament-display.active .dropdown-arrow {
    transform: rotate(180deg);
}
.tournament-dropdown {
    position: absolute;
    top: calc(100% + 5px);
    left: 0;
    right: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    z-index: 1001;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
    border: 1px solid rgba(0, 0, 0, 0.1);
    max-height: 300px;
    overflow: hidden;
}
.tournament-dropdown.show {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
.dropdown-content {
    max-height: 300px;
    overflow-y: auto;
    padding: 0.5rem 0;
}
.dropdown-loading {
    padding: 1rem;
    text-align: center;
    color: #666;
    font-style: italic;
}
.tournament-list {
    display: flex;
    flex-direction: column;
    overflow-x: hidden;
}
.tournament-item {
    padding: 0.75rem 1rem;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    position: relative;
}
.tournament-item:last-child {
    border-bottom: none;
}
.tournament-item:hover {
    background: linear-gradient(135deg, #f8faff, #e6f2ff);
    transform: translateX(5px);
}
.tournament-item.active {
    background: linear-gradient(135deg, #101F8D, #0066cc);
    color: white;
}
.tournament-item.active::before {
    content: '✓';
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    font-weight: bold;
    color: white;
}
.tournament-item-name {
    font-weight: 600;
    font-size: 0.9rem;
    color: inherit;
}
.tournament-item-date {
    font-size: 0.8rem;
    color: #666;
    font-style: italic;
}
.tournament-item.active .tournament-item-date {
    color: rgba(255, 255, 255, 0.8);
}
.no-tournaments {
    padding: 1rem;
    text-align: center;
    color: #999;
    font-style: italic;
}

/* Langue - Desktop */
.header-right {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-shrink: 0;
}
.lang-switch-container {
    display: flex;
    align-items: center;
}
#lang-switch ul {
    display: flex;
    list-style: none;
    gap: 1rem;
    margin: 0;
    padding: 0;
}
.icon-container {
    display: flex;
    align-items: center;
    padding: 0.35rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    gap: 0.3rem;
    background-color: rgba(0, 0, 0, 0.05);
    cursor: pointer;
}
.icon-container:hover {
    background-color: #dbeafe;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.08);
}
.icon-container.active {
    background-color: #e6f7ff;
    font-weight: 700;
    box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.05);
}
.icon {
    width: 20px;
    height: 14px;
    object-fit: cover;
    border: 1px solid rgba(0, 0, 0, 0.1);
    border-radius: 2px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}
.icon-container:hover .icon {
    transform: scale(1.05);
}
.lang-label {
    font-size: 0.8rem;
    color: #212529;
    font-weight: 600;
    transition: color 0.3s ease;
}
.icon-container:hover .lang-label {
    color: #1d4ed8;
}

/* Menu mobile */
.mobile-menu-btn {
    display: none;
    background: #CD0000;
    border: none;
    cursor: pointer;
    align-items: center;
    gap: 0.5rem;
    padding: 0.35rem 0.75rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 8px rgba(205, 0, 0, 0.25);
}
.mobile-menu-btn:hover,
.mobile-menu-btn:focus {
    background-color: #990000;
    box-shadow: 0 6px 12px rgba(205, 0, 0, 0.35);
    transform: translateY(-2px);
}
.menu-label {
    color: #ffffff;
    font-weight: 700;
    font-size: 0.9rem;
}
.hamburger-icon {
    width: 20px;
    height: 16px;
    position: relative;
    display: inline-block;
}
.hamburger-icon::before,
.hamburger-icon::after,
.hamburger-icon span {
    background-color: #ffffff;
    content: '';
    display: block;
    height: 2px;
    border-radius: 2px;
    position: absolute;
    width: 100%;
    transition: all 0.3s ease;
}
.hamburger-icon::before {
    top: 0;
}
.hamburger-icon::after {
    bottom: 0;
}
.hamburger-icon span {
    top: 50%;
    transform: translateY(-50%);
}
.mobile-menu-btn.active .hamburger-icon::before {
    transform: translateY(7px) rotate(45deg);
}
.mobile-menu-btn.active .hamburger-icon::after {
    transform: translateY(-7px) rotate(-45deg);
}
.mobile-menu-btn.active .hamburger-icon span {
    opacity: 0;
}

/* Langues mobile - dans le menu burger */
.mobile-lang-switcher {
    display: none;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.2);
    order: 999;
}
.mobile-lang-switcher .lang-title {
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    margin-bottom: 0.5rem;
    letter-spacing: 0.5px;
    text-align: center;
}
.mobile-lang-switcher ul {
    display: flex;
    justify-content: center;
    gap: 1rem;
    list-style: none;
    margin: 0;
    padding: 0;
}
.mobile-lang-switcher .icon-container {
    background-color: rgba(255, 255, 255, 0.15);
    padding: 0.5rem;
    border-radius: 8px;
    transition: all 0.3s ease;
}
.mobile-lang-switcher .icon-container:hover {
    background-color: rgba(255, 255, 255, 0.25);
    transform: translateY(-2px);
}
.mobile-lang-switcher .icon-container.active {
    background-color: rgba(255, 255, 255, 0.3);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
}
.mobile-lang-switcher .lang-label {
    color: white;
    font-weight: 700;
    font-size: 0.8rem;
}

/* Indicateur de scroll */
.scroll-progress-container {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 3px;
    background: transparent;
    z-index: 10;
    overflow: hidden;
}
.scroll-progress-bar {
    height: 100%;
    width: 0%;
    background: linear-gradient(to right, #0099ff, #101F8D);
    transition: width 0.1s linear;
}

/* Media Queries */
@media only screen and (max-width: 1200px) {
    .nav-links {
        gap: 0.4rem;
    }
    .nav-link {
        font-size: 0.85rem;
        padding: 0.35rem 0.65rem;
    }
    .site-title h1 {
        font-size: 1.4rem;
    }
    .club-logo {
        width: 65px;
        height: 65px;
    }
}

@media only screen and (max-width: 992px) {
    .header-content {
        flex-wrap: wrap;
        justify-content: space-between;
    }
    .main-nav {
        order: 3;
        width: 100%;
        padding: 0.5rem 0 0;
    }
    .header-right {
        order: 2;
    }
    .site-title h1 {
        font-size: 1.3rem;
    }
    .site-title .slogan {
        font-size: 0.9rem;
    }
    .nav-links {
        justify-content: flex-start;
        padding-left: 0.5rem;
    }
    
    /* Réduire la taille du sélecteur de tournoi */
    .tournament-display {
        min-width: 180px;
        padding: 0.5rem 0.8rem;
        font-size: 0.85rem;
    }
}

@media only screen and (max-width: 768px) {
    .header-content {
        flex-wrap: nowrap;
    }
    .main-nav {
        order: initial;
        width: auto;
        padding: 0;
    }
    
    /* Menu mobile */
    .nav-links {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background-color: #CD0000;
        flex-direction: column;
        width: 100%;
        z-index: 1000;
        padding: 0.5rem 0;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        align-items: stretch;
        border-bottom-left-radius: 8px;
        border-bottom-right-radius: 8px;
    }
    .nav-links.show {
        display: flex;
    }
    .nav-item {
        width: 100%;
    }
    .nav-link {
        width: 100%;
        text-align: center;
        padding: 0.75rem 1rem;
        border-radius: 0;
        box-shadow: none;
    }
    .nav-link:hover, 
    .nav-link:focus {
        transform: none;
        background-color: rgba(255, 255, 255, 0.1);
    }
    
    /* Afficher le menu burger */
    .mobile-menu-btn {
        display: flex;
    }
    
    /* Masquer le sélecteur de langue desktop et afficher dans le mobile */
    .lang-switch-container {
        display: none;
    }
    .mobile-lang-switcher {
        display: block;
    }
    
    .site-title h1 {
        font-size: 1.2rem;
    }
    .site-title .slogan {
        font-size: 0.85rem;
    }
    
    /* Sélecteur de tournoi responsive */
    .tournament-selector {
        margin: 0 0.5rem;
    }
    .tournament-display {
        min-width: 150px;
        padding: 0.4rem 0.6rem;
        font-size: 0.8rem;
    }
}

@media only screen and (max-width: 576px) {
    .logo-container {
        gap: 0.5rem;
    }
    .site-title h1 {
        font-size: 1.1rem;
    }
    .site-title .slogan {
        font-size: 0.8rem;
    }
    
    /* Ajustements sélecteur de tournoi */
    .tournament-selector {
        margin: 0 0.25rem;
    }
    .tournament-display {
        min-width: 120px;
        font-size: 0.75rem;
    }
}

@media only screen and (max-width: 480px) {
    .container {
        padding: 0 0.5rem;
    }
    .header-content {
        padding: 0 0;
    }
    .site-title h1 {
        font-size: 0.8rem;
    }
    .site-title .slogan {
        display: none;
    }
    .club-logo {
        width: 50px;
        height: 50px;
    }
    .logo-wrapper {
        border-radius: 8px;
    }
    .menu-label {
        display: none;
    }
    .mobile-menu-btn {
        padding: 0.35rem;
    }
    .header-content {
        min-height: 70px;
    }
    .scrolled .header-content {
        min-height: 60px;
    }
    
}

@media only screen and (max-width: 360px) {
    .site-title h1 {
        font-size: 0.6rem;
    }
    .tournament-display {
            min-width: 60px;
            font-size: 0.5rem;
        }
    .club-logo {
        width: 45px;
        height: 45px;
    }
}
</style>