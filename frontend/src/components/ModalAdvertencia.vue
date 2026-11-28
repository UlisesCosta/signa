<template>
  <Teleport to="body">
    <div v-if="abierto" class="modal-fondo" @click.self="cancelar">
      <div class="modal" role="dialog" aria-modal="true" :aria-labelledby="tituloId">
        <h2 :id="tituloId" class="modal-titulo">{{ titulo }}</h2>

        <div class="modal-cuerpo">
          <slot>{{ mensaje }}</slot>
        </div>

        <div class="modal-acciones">
          <button type="button" class="btn btn-secundario" @click="cancelar">
            {{ textoCancelar }}
          </button>
          <button type="button" class="btn btn-peligro" @click="confirmar">
            {{ textoConfirmar }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  abierto: { type: Boolean, default: false },
  titulo: { type: String, default: '¿Estás seguro?' },
  mensaje: { type: String, default: '' },
  textoConfirmar: { type: String, default: 'Confirmar' },
  textoCancelar: { type: String, default: 'Cancelar' },
})

const emit = defineEmits(['confirmar', 'cancelar'])

// id estable para el aria-labelledby (evita colisiones entre instancias).
const tituloId = computed(() => `modal-titulo-${Math.random().toString(36).slice(2, 8)}`)

function confirmar() {
  emit('confirmar')
}

function cancelar() {
  emit('cancelar')
}
</script>

<style scoped>
.modal-fondo {
  position: fixed;
  inset: 0;
  background: rgba(31, 35, 40, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  z-index: 100;
}

.modal {
  background: var(--color-superficie);
  border-radius: var(--radio);
  box-shadow: 0 8px 24px rgba(31, 35, 40, 0.3);
  max-width: 440px;
  width: 100%;
  padding: 1.25rem;
}

.modal-titulo {
  margin: 0 0 0.75rem;
  font-size: 1.15rem;
}

.modal-cuerpo {
  margin-bottom: 1.25rem;
  color: var(--color-texto);
}

.modal-acciones {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
}
</style>
