import template from './sw-product-detail.html.twig';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

Component.override('sw-product-detail', {
    template,
    inject: ['repositoryFactory'],

    data() {
        return {
            walRepo: null,
        };
    },

    createdComponent() {
        this.$super('createdComponent');
        this.initWal();
    },

    watch: {
        'product.id'() {
            this.initWal();
        },
    },

    methods: {
        async initWal(force = false) {
            if (!this.repositoryFactory) {
                return;
            }

            if (!this.walRepo) {
                this.walRepo = this.repositoryFactory.create('wal_product_type');
            }

            const product = this.product;
            if (!product || !product.id) {
                return;
            }

            if (!product.extensions) {
                this.$set(product, 'extensions', {});
            }

            if (!force && product.extensions.walProductType) {
                return;
            }

            const versionId = product.versionId || Shopware.Context.api.versionId;
            const criteria = new Criteria(1, 1);
            criteria.addFilter(Criteria.equals('productId', product.id));
            if (versionId) {
                criteria.addFilter(Criteria.equals('productVersionId', versionId));
            }

            const result = await this.walRepo.search(criteria, Shopware.Context.api);
            let entry = result.first();

            if (!entry) {
                entry = this.walRepo.create(Shopware.Context.api);
                entry.productId = product.id;
                entry.productVersionId = versionId;
                entry.productType = null;
                entry.productIdFromApi = null;
                entry._walShouldNotSave = true;
            }

            this.$set(product.extensions, 'walProductType', entry);
        },

        async onSave() {
            const ext = this.product?.extensions?.walProductType;
            const result = await this.$super('onSave');

            if (ext && this.walRepo && this.hasWalValues(ext)) {
                const hasChanges = this.walRepo.hasChanges(ext);

                if (hasChanges) {
                    delete ext._walShouldNotSave;
                    const versionId = this.product.versionId || Shopware.Context.api.versionId;
                    ext.productId = this.product.id;
                    ext.productVersionId = versionId;

                    if (ext.id) {
                        ext._isNew = false;
                    }

                    await this.walRepo.save(ext, Shopware.Context.api);
                    await this.initWal(true);
                }
            }

            return result;
        },

        hasWalValues(ext) {
            return ext.productType !== null && ext.productType !== '';
        },
    },
});
