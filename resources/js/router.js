import { createRouter, createWebHistory } from 'vue-router';
import DashboardVue from './components/DashboardVue.vue';
import ArticulosManager from './components/ArticulosManager.vue';
import EditorialesManager from './components/EditorialesManager.vue';
import NoticiasManager from './components/NoticiasManager.vue';
import EntrevistasManager from './components/EntrevistasManager.vue';
import CableATierraManager from './components/CableATierraManager.vue';
import RevistasManager from './components/RevistasManager.vue';
import ColumnistasManager from './components/ColumnistasManager.vue';
import ColumnistasShow from './components/ColumnistasShow.vue';
import AtractivosManager from './components/AtractivosManager.vue';
import DenunciasManager from './components/DenunciasManager.vue';
import SolicitudesManager from './components/SolicitudesManager.vue';
import TemasManager from './components/TemasManager.vue';

const routes = [
    {
        path: '/dashboard-vue',
        name: 'dashboard',
        component: DashboardVue,
        meta: {
            title: 'Dashboard'
        }
    },
    {
        path: '/dashboard-vue/articulos',
        name: 'articulos',
        component: ArticulosManager,
        meta: {
            title: 'Gestión de Artículos'
        }
    },
    {
        path: '/dashboard-vue/editoriales',
        name: 'editoriales',
        component: EditorialesManager,
        meta: {
            title: 'Gestión de Editoriales'
        }
    },
    {
        path: '/dashboard-vue/noticias',
        name: 'noticias',
        component: NoticiasManager,
        meta: {
            title: 'Gestión de Noticias'
        }
    },
    {
        path: '/dashboard-vue/entrevistas',
        name: 'entrevistas',
        component: EntrevistasManager,
        meta: {
            title: 'Gestión de Entrevistas'
        }
    },
    {
        path: '/dashboard-vue/revistas',
        name: 'revistas',
        component: RevistasManager,
        meta: {
            title: 'Gestión de Revistas'
        }
    },
    {
        path: '/dashboard-vue/columnistas',
        name: 'columnistas',
        component: ColumnistasManager,
        meta: { title: 'Gestión de Columnistas' }
    },
    {
        path: '/dashboard-vue/columnistas/:id',
        name: 'columnistas.show',
        component: ColumnistasShow,
        meta: { title: 'Detalle Columnista' }
    },

    {
        path: '/dashboard-vue/atractivos',
        name: 'atractivos',
        component: AtractivosManager,
        meta: {
            title: 'Gestión de Atractivos'
        }
    },

    {
        path: '/dashboard-vue/cable',
        name: 'cable',
        component: CableATierraManager,
        meta: {
            title: 'Cable a Tierra'
        }
    },
    {
        path: '/dashboard-vue/temas',
        name: 'temas',
        component: TemasManager,
        meta: {
            title: 'Temas'
        }
    },
    {
        path: '/dashboard-vue/solicitudes',
        name: 'solicitudes',
        component: SolicitudesManager,
        meta: {
            title: 'Quieren escribir'
        }
    },
    {
        path: '/dashboard-vue/denuncias',
        name: 'denuncias',
        component: DenunciasManager,
        meta: {
            title: 'Gestión de Denuncias'
        }
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes
});

export default router;
