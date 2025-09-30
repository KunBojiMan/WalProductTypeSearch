const { Component, Data } = Shopware;
const { Criteria } = Data;

const FILTER_NAME = 'wal-product-type-filter';
const POSITION_AFTER = 'product-states-filter';

Component.override('sw-product-list', {
    data() {
        return {
            walProductTypeFilterOptions: [],
            walProductTypeFilterLoaded: false,
        };
    },

    computed: {
        walProductTypeRepository() {
            return this.repositoryFactory.create('wal_product_type');
        },

        listFilterOptions() {
            const options = this.$super('listFilterOptions');

            options[FILTER_NAME] = {
                property: 'walProductType.productType',
                label: this.$tc('wal.filters.productTypeFilter.label'),
                placeholder: this.$tc('wal.filters.productTypeFilter.placeholder'),
                type: 'multi-select-filter',
                options: this.walProductTypeFilterOptions,
            };

            return options;
        },
    },

    created() {
        this.ensureWalProductTypeFilter();
        this.loadWalProductTypeFilterOptions();
    },

    methods: {
        ensureWalProductTypeFilter() {
            if (!Array.isArray(this.defaultFilters) || this.defaultFilters.includes(FILTER_NAME)) {
                return;
            }

            const insertIndex = this.defaultFilters.indexOf(POSITION_AFTER);

            if (insertIndex > -1) {
                this.defaultFilters.splice(insertIndex + 1, 0, FILTER_NAME);
            } else {
                this.defaultFilters.push(FILTER_NAME);
            }
        },

        async loadWalProductTypeFilterOptions() {
            if (this.walProductTypeFilterLoaded) {
                return;
            }

            this.walProductTypeFilterLoaded = true;

            try {
                const criteria = new Criteria(1, 500);
                const result = await this.walProductTypeRepository.search(criteria, Shopware.Context.api);

                this.walProductTypeFilterOptions = this.buildUniqueOptions(result);
            } catch (error) {
                this.handleFilterLoadError(error);
            }
        },

        buildUniqueOptions(entities) {
            const uniqueMap = new Map();

            entities.forEach((entity) => {
                const type = entity.productType?.trim();
                if (!type) return;

                const key = type.toLowerCase();
                if (!uniqueMap.has(key)) {
                    uniqueMap.set(key, { label: type, value: type });
                }
            });

            return Array.from(uniqueMap.values()).sort((a, b) => a.label.localeCompare(b.label));
        },

        handleFilterLoadError(error) {
            if (typeof this.createNotificationError === 'function') {
                this.createNotificationError({
                    message: error.message || this.$tc('global.notification.notificationSaveErrorMessage'),
                });
            }

            console.warn('Failed to load product type filter options:', error);
        },
    },
});
