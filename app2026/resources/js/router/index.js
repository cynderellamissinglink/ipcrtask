import { createRouter, createWebHistory } from 'vue-router';

const routes = [
    { path: '/', redirect: '/employees' },
    { path: '/employees', name: 'employees', meta: { title: 'create-employee' }, component: () => import('../views/EmployeesView.vue') },
    { path: '/matrix', name: 'matrix', meta: { title: 'create-output' }, component: () => import('../views/MatrixTreeView.vue') },
    { path: '/ipcr-employees', name: 'ipcrEmployees', meta: { title: 'ipcr-employees' }, component: () => import('../views/IpcrEmployeesView.vue') },
    { path: '/select-output-employee', name: 'selectOutputEmployee', meta: { title: 'select-output-employee' }, component: () => import('../views/SelectOutputEmployeeView.vue') },
];

export default createRouter({
    history: createWebHistory(),
    routes,
});