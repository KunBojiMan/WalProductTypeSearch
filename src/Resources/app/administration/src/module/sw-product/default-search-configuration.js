const associationFieldConfig = {
    productType: {
        _searchable: true,
        _score: 500,
    },
    productIdFromApi: {
        _searchable: false,
        _score: 80,
    },
};

const defaultSearchConfiguration = {
    _searchable: true,
    ...associationFieldConfig,
};

const ensureAssociationConfig = (config) => {
    if (!config) {
        return;
    }

    const association = config.walProductType || {};

    Object.entries(associationFieldConfig).forEach(([field, settings]) => {
        association[field] = {
            ...(association[field] || {}),
            ...settings,
        };
    });

    config.walProductType = {
        ...association,
    };
};

export default defaultSearchConfiguration;

export { ensureAssociationConfig };
