import { ensureAssociationConfig } from './default-search-configuration';

import './snippet';
import './page/sw-product-detail';
import './page/sw-product-list';
import './view/sw-product-detail-specifications';
import './view/wal-product-detail-product-type';

const { Module, Component, Application } = Shopware;

const ROUTE = Object.freeze({
    key: 'walProductType',
    name: 'sw.product.detail.walProductType',
    segment: 'wal-product-type',
    component: 'wal-product-detail-product-type',
    meta: {
        parentPath: 'sw.product.index',
        privilege: 'product.viewer',
    },
});

let resolvedComponent = null;

const getRouteComponent = () => {
    if (!resolvedComponent) {
        const viewComponent = Application?.view?.getComponentForRoute?.(ROUTE.component);
        resolvedComponent = viewComponent || Component.build(ROUTE.component);
    }

    return resolvedComponent;
};

const ensureManifestChild = (detailRoute) => {
    if (!detailRoute || Array.isArray(detailRoute.children)) {
        return;
    }

    if (!detailRoute.children) {
        detailRoute.children = {};
    }

    if (detailRoute.children[ROUTE.key]) {
        return;
    }

    detailRoute.children[ROUTE.key] = {
        component: ROUTE.component,
        path: ROUTE.segment,
        meta: { ...ROUTE.meta },
    };
};

const ensureRuntimeChild = (detailRoute) => {
    if (!detailRoute) {
        return null;
    }

    if (!Array.isArray(detailRoute.children)) {
        detailRoute.children = detailRoute.children ? Object.values(detailRoute.children) : [];
    }

    const existingChild = detailRoute.children.find((child) => child?.name === ROUTE.name);
    if (existingChild) {
        return existingChild;
    }

    const basePath = (detailRoute.path || '').replace(/\/$/, '');
    const asyncComponent = () => Promise.resolve(getRouteComponent());

    const childRoute = {
        name: ROUTE.name,
        path: basePath ? `${basePath}/${ROUTE.segment}` : ROUTE.segment,
        routeKey: ROUTE.key,
        isChildren: true,
        coreRoute: detailRoute.coreRoute,
        type: detailRoute.type,
        meta: { ...ROUTE.meta },
        component: asyncComponent,
    };

    detailRoute.children.push(childRoute);
    return childRoute;
};

const extendSearchConfiguration = (definition) => {
    if (!definition) {
        return;
    }

    ensureAssociationConfig(definition.defaultSearchConfiguration);

    if (definition.manifest) {
        ensureAssociationConfig(definition.manifest.defaultSearchConfiguration);
    }
};

const enhanceProductModule = (moduleDefinition) => {
    if (!moduleDefinition) {
        return;
    }

    extendSearchConfiguration(moduleDefinition);
    ensureManifestChild(moduleDefinition.manifest?.routes?.detail);

    const detailRoute = moduleDefinition.routes?.get?.('sw.product.detail');
    if (!detailRoute) {
        return;
    }

    const childRoute = ensureRuntimeChild(detailRoute);
    if (childRoute && moduleDefinition.routes && !moduleDefinition.routes.has(ROUTE.name)) {
        moduleDefinition.routes.set(ROUTE.name, childRoute);
    }
};

const hookModuleRegister = () => {
    const originalRegister = Module.register.bind(Module);

    Module.register = (name, config) => {
        if (name === 'sw-product') {
            extendSearchConfiguration(config);
            ensureManifestChild(config?.routes?.detail);
        }

        const result = originalRegister(name, config);

        if (name === 'sw-product') {
            const registryModule = Module.getModuleRegistry().get('sw-product');
            enhanceProductModule(registryModule);
        }

        return result;
    };
};

const registry = Module.getModuleRegistry();
const productModule = registry.get('sw-product');

if (productModule) {
    enhanceProductModule(productModule);
}

hookModuleRegister();
