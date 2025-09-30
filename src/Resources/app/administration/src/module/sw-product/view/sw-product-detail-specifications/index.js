import template from './sw-product-detail-specifications.html.twig';
const { Component } = Shopware;

Component.override('sw-product-detail-specifications', {
    template,

    inject: ['repositoryFactory'],

    computed: {
        walProductType() {
            if (!this.product?.extensions?.walProductType) {
                this.$nextTick(() => {
                    this.$parent?.ensureWalLoaded?.();
                });

                if (!this.product.extensions) {
                    this.$set(this.product, 'extensions', {});
                }

                if (!this.product.extensions.walProductType) {
                    const repo = this.$parent?.walRepo || this.repositoryFactory?.create('wal_product_type');
                    if (repo) {
                        const tempEntity = repo.create(Shopware.Context.api);
                        tempEntity.productId = this.product.id;
                        tempEntity.productVersionId = this.product.versionId || Shopware.Context.api.versionId;
                        tempEntity.productType = null;
                        tempEntity.productIdFromApi = null;
                        tempEntity._walShouldNotSave = true;
                        this.$set(this.product.extensions, 'walProductType', tempEntity);
                    }
                }
            }

            return this.product.extensions.walProductType;
        },
    },
});
