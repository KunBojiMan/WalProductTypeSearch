import DomAccess from 'src/helper/dom-access.helper';
import Iterator from 'src/helper/iterator.helper';
import FilterMultiSelectPlugin from 'src/plugin/listing/filter-multi-select.plugin';

export default class WalProductTypeFilterPlugin extends FilterMultiSelectPlugin {
    getValues() {
        const checkedCheckboxes = DomAccess.querySelectorAll(
            this.el,
            `${this.options.checkboxSelector}:checked`,
            false,
        );

        const selection = [];

        if (checkedCheckboxes) {
            Iterator.iterate(checkedCheckboxes, (checkbox) => {
                const value = checkbox.dataset.filterValue;

                if (value !== undefined) {
                    selection.push(value);
                }
            });
        }

        this.selection = selection;
        this._updateCount();

        const values = {};
        values[this.options.name] = selection;

        return values;
    }

    getLabels() {
        const activeCheckboxes = DomAccess.querySelectorAll(this.el, `${this.options.checkboxSelector}:checked`, false);

        const labels = [];

        if (activeCheckboxes) {
            Iterator.iterate(activeCheckboxes, (checkbox) => {
                labels.push({
                    label: checkbox.dataset.label,
                    id: checkbox.dataset.filterValue,
                });
            });
        }

        return labels;
    }

    setValuesFromUrl(params = {}) {
        const raw = params[this.options.name];
        const values = raw ? raw.split('|') : [];

        const checkboxes = DomAccess.querySelectorAll(this.el, this.options.checkboxSelector, false);

        if (!checkboxes) {
            this.selection = [];
            this._updateCount();

            return false;
        }

        const nextSelection = [];

        Iterator.iterate(checkboxes, (checkbox) => {
            const value = checkbox.dataset.filterValue;
            const shouldCheck = value !== undefined && values.includes(value);

            checkbox.checked = shouldCheck;

            if (shouldCheck) {
                nextSelection.push(value);
            }
        });

        const previous = this.selection.slice().sort().join('|');
        const current = nextSelection.slice().sort().join('|');
        const stateChanged = previous !== current;

        this.selection = nextSelection;
        this._updateCount();

        return stateChanged;
    }

    reset(id) {
        const checkboxes = DomAccess.querySelectorAll(this.el, this.options.checkboxSelector, false);

        if (!checkboxes) {
            return;
        }

        Iterator.iterate(checkboxes, (checkbox) => {
            if (checkbox.dataset.filterValue === id) {
                checkbox.checked = false;
            }
        });
    }
}
