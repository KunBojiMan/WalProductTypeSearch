# WalProductTypeSearch Plugin

## Shopware 6 Developer Application Task

A comprehensive plugin for Shopware 6.6.9.* implementing product type filtering and search functionality with full Elasticsearch integration for both admin backend and storefront.

## Installation & Setup

### 1. Docker Environment

```bash
docker compose up -d
```

The `docker-compose.yml` includes:
- **Dockware/dev:6.6.9.0** - Shopware development environment
- **Elasticsearch 7.17.26** - Fully configured for frontend and admin
- **Volume mapping** - Plugin directory for easy development

### 2. Plugin Installation

**Option A: ZIP Upload via Admin**
- Upload plugin as ZIP via Shopware Admin → Extensions → My extensions

**Option B: SSH/CLI Installation**
```bash
# Upload plugin to src/custom/plugins/
bin/console plugin:refresh
bin/console plugin:install --activate WalProductTypeSearch
```

### 3. Elasticsearch Indexing

After plugin installation and when adding new product type entries:

```bash
bin/console es:index              # Storefront indexing
bin/console es:admin:index        # Admin backend indexing
```

## Implemented Features

### Admin Backend (Fully Implemented)

#### Product Data Extension
- **New table**: `wal_product_type` with product referencing
- **Fields implemented**:
  - `productIdFromApi` (Integer) - External API ID, visible but not editable
  - `productType` (String) - Product type (Books, CD-ROMs, etc.), editable
- **Integration**: Fields available under Product → Specifications tab

#### Product Listing Enhancements
- **New column**: `productType` in product overview (Catalog → Products)
- **Admin search**: Elasticsearch integration for product type search
  - Example: "Books" finds all products with `productType = Books`
- **Multi-select filter**: Dynamic filter for all existing product types

### Storefront (Fully Implemented)

#### Product Filter
- **Multi-select filter** for product types in product listings
- **Dynamic data**: All existing product types from database
- **Multiple selection**: Filter by multiple product types simultaneously

#### Storefront Search Integration
- **Elasticsearch integration**: Product types considered in frontend search
- **Example**: Search for "Books" finds all products with `productType = Books`

## Technical Implementation

### Architecture

#### Core Components
- **Entity Definition**: `WalProductTypeDefinition` (src/Core/Content/WalProductType/WalProductTypeDefinition.php)
  - Custom entity with `productIdFromApi` and `productType` fields
  - `SearchRanking::HIGH_SEARCH_RANKING` flag for optimized search
  - OneToOne association with `ProductDefinition`
- **Product Extension**: `ProductExtension` (src/Core/Content/Product/ProductExtension.php)
  - Extends product entity with `walProductType` OneToOne association

#### Database & Migrations
- **Migration 1758282893**: Creates `wal_product_type` table (src/Migration/Migration1758282893CreateWalProductType.php)
  - Foreign key constraint to `product` table with CASCADE actions
  - Indexes on `product_id`, `product_type`, and `product_id_from_api` for performance
- **Migration 1758798606**: Configures storefront search fields (src/Migration/Migration1758798606StorefrontSearch.php)
  - Registers `walProductType.productType` (nested field) as searchable
  - Registers `walProductTypeFlat` (keyword field) as searchable
  - Tokenization enabled, ranking: 500, for full-text search capability

#### Elasticsearch Integration

**Storefront Indexing** (src/Elasticsearch/Product/WalProductEsDecorator.php):
- Decorates `ElasticsearchProductDefinition`
- **Mapping**: Adds two fields to ES index:
  - `walProductType` (nested): Contains `productType` (text) and `productIdFromApi` (keyword)
  - `walProductTypeFlat` (keyword): Flat representation for filtering and aggregations
- **Data fetching**: Joins `wal_product_type` table during ES indexing
- Safe handling: Checks table existence before querying (migration-safe)

**Admin Backend Indexing** (src/Elasticsearch/Admin/Indexer/WalProductAdminSearchIndexerDecorator.php):
- Decorates `ProductAdminSearchIndexer`
- Appends product type data to `textBoosted` and `text` fields
- Includes: `productType`, `productName`, `productNumber`, `productIdFromApi`
- Enables admin search for product types via existing search bar

#### Storefront Filter Implementation

**Filter Handler** (src/Core/Content/Product/SalesChannel/Listing/Filter/WalProductTypeListingFilterHandler.php):
- Implements `AbstractListingFilterHandler`
- Reads `wal_product_type` parameter from GET/POST requests
- Creates `EqualsAnyFilter` for `walProductTypeFlat` field
- Returns `Filter` object with `TermsAggregation` for multi-select options

**Event Subscriber** (src/Subscriber/ProductListingSubscriber.php):
- Subscribes to `ProductListingCriteriaEvent`
- Automatically adds `walProductType` association to criteria
- Adds `TermsAggregation` on `walProductTypeFlat` for filter generation
- Enables filter via request parameter

**Frontend Templates**:
- **Filter Panel**: `src/Resources/views/storefront/component/listing/filter-panel.html.twig`
  - Extends standard filter panel with product type filter
- **Filter Component**: `src/Resources/views/storefront/component/listing/filter/filter-multi-select.html.twig`
  - Custom multi-select filter template
- **Filter Items**: `src/Resources/views/storefront/component/listing/filter/filter-multi-select-list-item.html.twig`
  - Individual filter option rendering

**JavaScript Plugin** (src/Resources/app/storefront/src/plugin/wal-product-type-filter.plugin.js):
- Extends Shopware's `FilterMultiSelectPlugin`
- Handles multi-selection state management
- AJAX integration for dynamic filtering

#### Admin Interface Extensions

**Product Detail View**:
- **Custom Tab**: `wal-product-detail-product-type` view component
- **Location**: Product → Specifications tab
- **Fields**:
  - `productIdFromApi`: Readonly display field
  - `productType`: Editable text field with high search ranking

**Product Listing View**:
- **Column Extension**: Adds `productType` column to product grid
- **Search Integration**: Admin search bar includes product type data
- **Filter Extension**: Multi-select filter in product list (planned/optional)

### Data Management
- **CSV Import**: Product type data importable via standard Shopware import/export (valid product ID references required)
- **Admin Interface**: Manual editing under Product → Specifications → Product Type
- **Data Integrity**: Foreign key constraints ensure referential integrity
- **API Aware**: All fields flagged as `ApiAware` for REST API access

### Performance & Scalability
- **Elasticsearch optimization**: All search and filter operations via Elasticsearch
  - No database queries during search/filter operations (except ES indexing)
  - `walProductTypeFlat` keyword field enables fast aggregations
- **Bucket aggregation**: `TermsAggregation` efficiently generates filter options from ES
- **Database indexes**: Optimized indexes on `product_type` and `product_id_from_api`
- **Caching**: Template caching and Elasticsearch query optimization
- **Lazy loading**: Product type data only loaded when needed via associations

### Service Configuration
All services auto-configured via `src/Resources/config/services.xml`:
- Entity definitions and extensions
- Elasticsearch decorators with decoration pattern
- Filter handlers and event subscribers
- Dependency injection for `Connection` and decorated services

