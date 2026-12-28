import alertBanner from './alert-banner';
import confirmDialog from './confirm-dialog';
import dataTable, { perPageSelect } from './data-table';
import imageUpload from './image-upload';
import notificationBell from './notification-bell';
import pageLoader from './page-loader';
import passwordField from './password-field';
import periodTabs from './period-tabs';
import searchableSelect from './searchable-select';
import sidebarLayout from './sidebar-layout';
import toastManager from './toast-manager';
import wysiwygEditor from './wysiwyg-editor';

export function registerAlpineComponents(Alpine) {
    Alpine.data('alertBanner', alertBanner);
    Alpine.data('confirmDialog', confirmDialog);
    Alpine.data('dataTable', dataTable);
    Alpine.data('imageUpload', imageUpload);
    Alpine.data('notificationBell', notificationBell);
    Alpine.data('pageLoader', pageLoader);
    Alpine.data('passwordField', passwordField);
    Alpine.data('periodTabs', periodTabs);
    Alpine.data('perPageSelect', perPageSelect);
    Alpine.data('searchableSelect', searchableSelect);
    Alpine.data('sidebarLayout', sidebarLayout);
    Alpine.data('toastManager', toastManager);
    Alpine.data('wysiwygEditor', wysiwygEditor);
}
