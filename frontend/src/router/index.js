import { createRouter, createWebHistory } from 'vue-router'
import HubView from '@/views/HubView.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import UsuarioLayout from '@/layouts/UsuarioLayout.vue'
import PanelAdminView from '@/views/PanelAdminView.vue'
import FirmarCertificadosView from '@/views/FirmarCertificadosView.vue'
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
      { path: '', redirect: '/admin/certificado' },
      { path: 'certificado', name: 'admin-certificado', component: PanelAdminView },
      { path: 'firmar', name: 'admin-firmar', component: FirmarCertificadosView },
      { path: 'solicitudes', name: 'admin-solicitudes', component: RevisionView },
    ],
  },

  {
    path: '/usuario',
    component: UsuarioLayout,
    children: [
      { path: '', redirect: '/usuario/certificado' },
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