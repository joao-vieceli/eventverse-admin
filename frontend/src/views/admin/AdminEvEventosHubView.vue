<script setup lang="ts">
import AdminHubMenu from '../../components/admin/AdminHubMenu.vue'

const items = [
  {
    path: '/',
    label: 'Painel',
    description: 'Visão geral — métricas, vendas e atalhos',
    icon: 'chart',
  },
  {
    path: '/events',
    label: 'Eventos',
    description: 'Listar, criar, editar e gerenciar cada evento',
    icon: 'ticket',
  },
  {
    path: '/check-in',
    label: 'Check-in',
    description: 'Validar ingresso pelo código na entrada',
    icon: 'check',
  },
  {
    path: '/finance',
    label: 'Financeiro',
    description: 'Extrato, filtros, reembolsos e exportação',
    icon: 'receipt',
  },
]
</script>

<template>
  <AdminHubMenu
    title="EV - Eventos"
    description="Escolha o módulo operacional para gerenciar seus eventos."
    :items="items"
  />
</template>
