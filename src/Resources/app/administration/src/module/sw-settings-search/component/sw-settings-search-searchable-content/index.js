const { Component } = Shopware;

Component.override('sw-settings-search-searchable-content', {
    created() {
        this.walRegisterProductTypeFields();
    },

    methods: {
        walRegisterProductTypeFields() {
            if (!Array.isArray(this.fieldConfigs)) {
                return;
            }

            const additionalFields = [
                {
                    label: this.$tc('wal.searchConfigFields.productType'),
                    value: 'walProductType.productType',
                    defaultConfigs: {
                        searchable: true,
                        ranking: 500,
                        tokenize: true,
                    },
                },
                {
                    label: this.$tc('wal.searchConfigFields.productTypeFlat'),
                    value: 'walProductTypeFlat',
                    defaultConfigs: {
                        searchable: true,
                        ranking: 500,
                        tokenize: true,
                    },
                },
            ];

            additionalFields.forEach((field) => {
                if (!this.fieldConfigs.some((existingField) => existingField.value === field.value)) {
                    this.fieldConfigs.push(field);
                }
            });
        },
    },
});
