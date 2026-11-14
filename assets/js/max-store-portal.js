document.addEventListener('alpine:init', () => {
    registerMaxStore();
});

if (window.Alpine) { registerMaxStore(); }

function registerMaxStore() {
    if (window.MaxStoreRegistered) return;
    window.MaxStoreRegistered = true;

    Alpine.data('MaxStorePortal', () => ({
        tab: 'dashboard',
        items: [],
        stats: {},
        settings: {},
        isLoading: false,
        isSaving: false,
        currentPage: 1,
        totalPages: 1,
        showEditModal: false,
        showCreateModal: false,
        showTeamModal: false,
        mobileMenuOpen: false,
        modalTitle: '',
        modalType: '',
        form: {},
        toast: { show: false, message: '', type: 'success' },

        init() {
            if (typeof maxStoreConfig === 'undefined') return;
            this.fetchData();
        },

        setTab(newTab) {
            this.tab = newTab;
            this.mobileMenuOpen = false;
            this.currentPage = 1;
            this.items = [];
            this.fetchData();
        },

        getEndpointAction() {
            const actions = {
                'dashboard': 'max_store_get_dashboard',
                'orders': 'max_store_get_orders',
                'products': 'max_store_get_products',
                'team': 'max_store_get_team',
                'settings': 'max_store_get_settings',
                'earnings': 'max_store_get_dashboard',
                'customers': 'max_store_get_customers'
            };
            return actions[this.tab] || '';
        },

        async fetchData(page = 1) {
            if (typeof maxStoreConfig === 'undefined') return;
            
            this.isLoading = true;
            this.currentPage = page;
            const action = this.getEndpointAction();
            if (!action) return;

            const fd = new FormData();
            fd.append('action', action);
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('page', page);

            try {
                const res = await fetch(maxStoreConfig.ajaxUrl, { method: 'POST', body: fd });
                const r = await res.json();
                
                if (r.success) {
                    if (this.tab === 'dashboard' || this.tab === 'earnings') {
                        this.stats = r.data;
                    } else if (this.tab === 'settings') {
                        this.settings = r.data;
                    } else {
                        if (r.data.rows) {
                            this.items = r.data.rows;
                            this.totalPages = r.data.total_pages;
                        } else {
                            this.items = r.data;
                            this.totalPages = 1;
                        }
                    }
                } else {
                    this.showToast(r.data, 'error');
                }
            } catch (e) {
                this.showToast('Connection error', 'error');
            } finally {
                this.isLoading = false;
            }
        },

        // --- CRUD: Products ---
        editProduct(p) {
            this.form = { 
                id: p.id, 
                name: p.name, 
                desc: p.desc, 
                price: p.raw_price, 
                stock: p.raw_stock,
                image_preview: p.image 
            };
            
            this.modalTitle = 'Edit: ' + p.name;
            this.modalType = 'product';
            this.showEditModal = true;
        },

        async saveProduct() {
            this.isSaving = true;
            const fd = new FormData();
            fd.append('action', 'max_store_save_product');
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('product_id', this.form.id);
            fd.append('name', this.form.name);
            fd.append('desc', this.form.desc);
            fd.append('price', this.form.price);
            fd.append('stock', this.form.stock);
            
            // Handle Image Upload
            if (this.$refs.editProductImage && this.$refs.editProductImage.files.length) {
                fd.append('image', this.$refs.editProductImage.files[0]);
            }

            await this.submitRequest(fd, () => {
                this.showEditModal = false;
                this.fetchData(this.currentPage);
            });
        },

        async deleteProduct(id) {
            if (!confirm('Are you sure you want to delete this product?')) return;
            this.isSaving = true;
            
            const fd = new FormData();
            fd.append('action', 'max_store_delete_product');
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('product_id', id);

            await this.submitRequest(fd, () => {
                this.showEditModal = false;
                this.fetchData(this.currentPage);
            });
        },

        openCreateModal() { this.form = { name: '', price: '', stock: '', desc: '' }; this.showCreateModal = true; },

        async createProduct() {
            this.isSaving = true;
            const fd = new FormData();
            fd.append('action', 'max_store_create_product');
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('name', this.form.name);
            fd.append('price', this.form.price);
            fd.append('stock', this.form.stock);
            fd.append('desc', this.form.desc);
            if (this.$refs.productImage && this.$refs.productImage.files.length) fd.append('image', this.$refs.productImage.files[0]);

            await this.submitRequest(fd, () => {
                this.showCreateModal = false;
                this.setTab('products');
            });
        },

        // --- CRUD: Orders ---
        editOrder(o) {
            this.form = { id: o.id, status: o.status_slug };
            this.modalTitle = 'Order #' + o.number;
            this.modalType = 'order';
            this.showEditModal = true;
        },

        async saveOrder() {
            this.isSaving = true;
            const fd = new FormData();
            fd.append('action', 'max_store_update_order');
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('order_id', this.form.id);
            fd.append('status', this.form.status);

            await this.submitRequest(fd, () => {
                this.showEditModal = false;
                this.fetchData(this.currentPage);
            });
        },

        // --- CRUD: Team ---
        openTeamModal() { this.form = { name: '', email: '', password: '' }; this.showTeamModal = true; },

        async createTeam() {
            this.isSaving = true;
            const fd = new FormData();
            fd.append('action', 'max_store_create_team');
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('name', this.form.name);
            fd.append('email', this.form.email);
            fd.append('password', this.form.password);

            await this.submitRequest(fd, () => {
                this.showTeamModal = false;
                this.fetchData();
            });
        },

        async deleteTeam(id) {
            if (!confirm('Remove this user?')) return;
            const fd = new FormData();
            fd.append('action', 'max_store_delete_team');
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('user_id', id);
            await this.submitRequest(fd, () => this.fetchData());
        },

        // --- Settings ---
        async saveSettings() {
            this.isSaving = true;
            const fd = new FormData();
            fd.append('action', 'max_store_save_settings');
            fd.append('nonce', maxStoreConfig.nonce);
            fd.append('paypal_email', this.settings.paypal_email);
            await this.submitRequest(fd);
        },

        // --- Helpers ---
        async submitRequest(fd, onSuccess = null) {
            if (typeof maxStoreConfig === 'undefined') return;
            try {
                const res = await fetch(maxStoreConfig.ajaxUrl, { method: 'POST', body: fd });
                const r = await res.json();
                if (r.success) {
                    this.showToast(typeof r.data === 'string' ? r.data : 'Success', 'success');
                    if (onSuccess) onSuccess();
                } else {
                    this.showToast(r.data, 'error');
                }
            } catch (e) {
                this.showToast('Network Error', 'error');
            } finally {
                this.isSaving = false;
            }
        },

        showToast(msg, type) {
            this.toast = { show: true, message: msg, type: type };
            setTimeout(() => this.toast.show = false, 3000);
        }
    }));
}