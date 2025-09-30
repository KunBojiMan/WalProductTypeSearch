import WalProductTypeFilterPlugin from './plugin/wal-product-type-filter.plugin';

const PluginManager = window.PluginManager;

PluginManager.register('WalProductTypeFilter', WalProductTypeFilterPlugin, '[data-wal-product-type-filter]');
