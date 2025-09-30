import template from './wal-product-detail-product-type.html.twig';

const { Component } = Shopware;
const { mapState, mapGetters } = Component.getComponentHelper();

Component.register('wal-product-detail-product-type', {
    template,
    compatConfig: Shopware.compatConfig,
    inject: ['acl'],
    data() {
        return {
            localLoading: true,
        };
    },
    computed: {
        ...mapState('swProductDetail', ['product', 'loading']),
        ...mapGetters('swProductDetail', ['isLoading']),
        displayIsLoading() {
            return this.isLoading || this.localLoading;
        },
        productTypeExtension() {
            return this.product?.extensions?.walProductType ?? null;
        },
    },
    watch: {
        product: {
            immediate: true,
            handler(newProduct) {
                if (newProduct && newProduct.id) {
                    this.localLoading = false;
                }
            },
        },
        isLoading: {
            immediate: true,
            handler(newIsLoading) {
                if (!newIsLoading && this.product) {
                    this.localLoading = false;
                }
            },
        },
        productTypeExtension: {
            immediate: true,
            handler(value) {
                if (value) {
                    this.localLoading = false;
                }
            },
        },
    },
});
