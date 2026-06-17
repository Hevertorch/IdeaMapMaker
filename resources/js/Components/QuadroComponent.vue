<template>
  <div class="quadro-container" style="width: 100vw; height: 100vh; background: #2c3e50; position: relative; overflow: hidden;">
    
    <button @click="criarNode" style="position: absolute;
     top: 20px;
      left: 20px; 
      z-index: 10; 
      background: #8ecaf1;
      border: solid 1px #ffffff;
      padding: 10px 15px; 
      cursor: pointer; 
      font-weight: bold; 
      border-radius: 7px;">
      + Nova Nota
    </button>

    <div v-for="node in nodes" :key="node.id" 
         :style="{ left: node.x + 'px', top: node.y + 'px', position: 'absolute' }"
         class="post-it">
      <div class="post-it-titulo">{{ node.titulo }}</div>
      <div class="post-it-conteudo">{{ node.conteudo }}</div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const nodes = ref([]);

const carregarDados = async () => {
  const response = await axios.get('/quadro/dados');
  nodes.value = response.data.nodes;
};

const criarNode = async () => {
  const novoNode = {
    titulo: "Nova Ideia",
    conteudo: "Clique para editar o texto...",
    x: Math.floor(Math.random() * 400) + 100,
    y: Math.floor(Math.random() * 300) + 100
  };

  try {
    await axios.post('/quadro/node', novoNode);
    
    carregarDados();
  } catch (error) {

    console.error("⚠️ ERRO REAL DO LARAVEL:", error.response?.data?.message);
    console.error("📍 ONDE:", error.response?.data?.file, "- LINHA:", error.response?.data?.line);
    
    carregarDados();
  }};

</script>

<style scoped>
.post-it { 
  background: #f1c40f; 
  padding: 15px; 
  border-radius: 5px;
  box-shadow: 2px 2px 10px rgba(0,0,0,0.3);
  color: black;
  min-width: 150px;
  max-width: 250px;
  user-select: none;
}

.post-it-titulo {
  font-weight: bold;
  border-bottom: 1px solid rgba(0,0,0,0.1);
  padding-bottom: 5px;
  margin-bottom: 5px;
  text-transform: uppercase;
  font-size: 0.9em;
}

.post-it-conteudo {
  font-size: 0.85em;
  color: #333;
}
</style>