import { createRouter, createWebHashHistory } from 'vue-router';
import qs from 'qs';

import RolesList from '../pages/roles-list.vue';
import RoleEditionForm from '../pages/role-edition-form.vue'

const { __ } = wp.i18n;

const routes = [
    { path: '/', redirect:'/roles' },
    { path: '/roles', name: 'RolesList', component: RolesList, meta: { title: __('Tainacan User Roles', 'tainacan') } },
    { path: '/roles/:roleSlug([a-z0-9_-]+)', name: 'RoleEditionForm', component: RoleEditionForm, meta: { title: __('Editing User Role', 'tainacan') } },
];

export default createRouter({
    routes,
    history: createWebHashHistory(),
    // set custom query resolver
    parseQuery(query) {
        return qs.parse(query);
    },
    stringifyQuery(query) {
        let result = qs.stringify(query);
        return result ? result : '';
    }
});