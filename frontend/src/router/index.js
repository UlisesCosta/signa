import { createRouter, createWebHistory } from 'vue-router'
import PanelAdminView from '@/views/PanelAdminView.vue'
import PanelUsuarioView from '@/views/PanelUsuarioView.vue'
import SolicitudEmpleoView from '@/views/SolicitudEmpleoView.vue'
import RevisionView from '@/views/RevisionView.vue'

const routes = [
  { path: '/', redirect: '/admin' },
  { path: '/admin', name: 'admin', component: PanelAdminView },
  { path: '/usuario', name: 'usuario', component: PanelUsuarioView },
  { path: '/solicitud', name: 'solicitud', component: SolicitudEmpleoView },
  { path: '/revision', name: 'revision', component: RevisionView },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

export default router
