<template>
  <div class="home-container">
    <div class="hero">
      <h1 class="title">Idea Map Maker 🗺️</h1>
      <p class="subtitle">Crie, conecte e organize as suas ideias em tempo real.</p>
      
      <Link href="/quadro/novo" method="post" as="button" type="button" class="btn-criar">
        + Criar Novo Mapa
      </Link>
    </div>

    <div v-if="historico.length > 0" class="historico-container">
      <h3 class="historico-title">Seus Mapas Recentes</h3>
      
      <div v-for="mapa in historico" :key="mapa.codigo" class="historico-item">
        <div class="historico-info" @click="irParaMapa(mapa.codigo)">
          <div class="historico-codigo">Quadro {{ mapa.codigo }}</div>
          <div class="historico-data">Acessado em: {{ mapa.data }}</div>
        </div>
        <button @click="irParaMapa(mapa.codigo)" class="btn-abrir">Abrir</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';

const historico = ref([]);

onMounted(() => {
  historico.value = JSON.parse(localStorage.getItem('mapmaker_historico') || '[]');
});

const irParaMapa = (codigo) => {
  window.location.href = `/q/${codigo}`;
};
</script>

<style scoped>
.home-container {
  background-color: #2c3e50;
  min-height: 100vh;
  color: white;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  font-family: sans-serif;
  padding: 20px;
}

.hero {
  text-align: center;
  margin-bottom: 50px;
}

.title {
  font-size: 3.5em;
  margin-bottom: 10px;
  color: #ecf0f1;
}

.subtitle {
  color: #bdc3c7;
  font-size: 1.2em;
  margin-bottom: 40px;
}

.btn-criar {
  background: #2ecc71;
  color: white;
  border: none;
  padding: 15px 35px;
  font-size: 1.3em;
  border-radius: 8px;
  cursor: pointer;
  font-weight: bold;
  box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
  transition: all 0.2s ease;
}

.btn-criar:hover {
  background: #27ae60;
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(46, 204, 113, 0.6);
}

.btn-criar:active {
  transform: translateY(1px);
}

.historico-container {
  width: 100%;
  max-width: 500px;
  background: #1a252f;
  padding: 20px 25px;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.historico-title {
  margin-top: 0;
  border-bottom: 2px solid #34495e;
  padding-bottom: 15px;
  margin-bottom: 15px;
  color: #ecf0f1;
}

.historico-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 0;
  border-bottom: 1px solid rgba(255,255,255,0.05);
}

.historico-item:last-child {
  border-bottom: none;
}

.historico-info {
  cursor: pointer;
}

.historico-codigo {
  font-weight: bold;
  color: #3498db;
  font-size: 1.1em;
}

.historico-data {
  font-size: 0.85em;
  color: #7f8c8d;
  margin-top: 4px;
}

.btn-abrir {
  background: #34495e;
  color: white;
  border: none;
  padding: 8px 15px;
  border-radius: 6px;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-abrir:hover {
  background: #3498db;
}
</style>