import { createRouter, createWebHistory } from 'vue-router'
import HubView from '@/views/HubView.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import UsuarioLayout from '@/layouts/UsuarioLayout.vue'
import ZonaAdminView from '@/views/ZonaAdminView.vue'
import ZonaUsuarioView from '@/views/ZonaUsuarioView.vue'
import PanelAdminView from '@/views/PanelAdminView.vue'
import PanelUsuarioView from '@/views/PanelUsuarioView.vue'
import SolicitudEmpleoView from '@/views/SolicitudEmpleoView.vue'
import EstadoCertificadoView from '@/views/EstadoCertificadoView.vue'
import RevisionView from '@/views/RevisionView.vue'
import NoEncontradaView from '@/views/NoEncontradaView.vue'

const routes = [
  { path: '/', name: 'hub', component: HubView },

  {
    path: '/admin',
    component: AdminLayout,
    children: [
      { path: '', name: 'admin', component: ZonaAdminView },
      { path: 'certificado', name: 'admin-certificado', component: PanelAdminView },
      { path: 'solicitudes', name: 'admin-solicitudes', component: RevisionView },
    ],
  },

  {
    path: '/usuario',
    component: UsuarioLayout,
    children: [
      { path: '', name: 'usuario', component: ZonaUsuarioView },
      { path: 'certificado', name: 'usuario-certificado', component: PanelUsuarioView },
      { path: 'solicitud', name: 'usuario-solicitud', component: SolicitudEmpleoView },
      { path: 'estado', name: 'usuario-estado', component: EstadoCertificadoView },
    ],
  },

  { path: '/:pathMatch(.*)*', name: 'no-encontrada', component: NoEncontradaView },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

export default router