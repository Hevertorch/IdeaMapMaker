<template>
  <div class="quadro-container" 
       @mousemove="onDrag" 
       @mouseup="stopDrag"
       style="width: 100vw; height: 100vh; background: #2c3e50; position: relative; overflow: hidden;">
    
    <button @click="criarNode" style="
    position: absolute; 
    top: 20px; 
    left: 20px;
     z-index: 10;
      padding: 10px 15px;
       cursor: pointer; 
       font-weight: bold;
        border-radius: 5px;
         background: #5e90ad; 
         color: white;
          border: none;
           box-shadow: 2px 2px 5px rgba(0,0,0,0.3);
           transition: background 0.3s ease;
           border: solid 2px #CADACA;">
      + Nova Nota
    </button>

    
    <div v-for="node in nodes" :key="node.id" 
         class="post-it"
         :style="{ 
            left: node.x + 'px', 
            top: node.y + 'px', 
            position: 'absolute',
            backgroundColor: node.cor || '#f1c40f',
            color: corDoTexto(node.cor || '#f1c40f'),
         }">
      
      <div class="top-bar">
        <div class="drag-handle" @mousedown="startDrag($event, node)">
          ⠿ Mover
        </div>
        <button class="delete-btn" @click="deletarNode(node.id)">✕</button>
      </div>

      <input type="text" 
             v-model="node.titulo" 
             @change="atualizarNode(node)" 
             class="post-it-titulo" 
             placeholder="Título..." />

      <input type="color" 
             v-model="node.cor" 
             @change="atualizarNode(node)" 
             class="post-it-cor" 
             style="width: 100%; height: 30px; border: none; margin-bottom: 5px; cursor: pointer; background: transparent;" />

      <textarea v-model="node.conteudo" 
                @change="atualizarNode(node)" 
                class="post-it-conteudo" 
                placeholder="Escreva a sua ideia..."></textarea>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const nodes = ref([]);

let draggedNode = null;
let offset = { x: 0, y: 0 };

const corDoTexto = (hexCor) => {
  if (!hexCor) return '#000000'; // Prevenção de erro
  
  const hex = hexCor.replace('#', '');
  
  const r = parseInt(hex.substring(0, 2), 16);
  const g = parseInt(hex.substring(2, 4), 16);
  const b = parseInt(hex.substring(4, 6), 16);
  
  const luminosidade = ((r * 299) + (g * 587) + (b * 114)) / 1000;
  
  return luminosidade > 128 ? '#000000' : '#ffffff';
};

const carregarDados = async () => {
  const response = await axios.get('/quadro/dados');
  nodes.value = response.data.nodes;
};

const criarNode = async () => {
  const novoNode = {
    titulo: "Nova Ideia",
    conteudo: "Clique para editar o texto...",
    cor: "#F1C411",
    x: Math.floor(Math.random() * 400) + 100,
    y: Math.floor(Math.random() * 300) + 100
  };

  try {
    await axios.post('/quadro/node', novoNode);
    carregarDados();
  } catch (error) {
    console.error("⚠️ ERRO REAL DO LARAVEL:", error.response?.data?.message);
    carregarDados();
  }
};

const atualizarNode = async (node) => {
  try {
    await axios.put(`/quadro/node/${node.id}`, node);
  } catch (error) {
    console.error("⚠️ ERRO REAL DO LARAVEL:", error.response?.data?.message);
    carregarDados();
  }
};

const deletarNode = async (nodeId) => {
  try {
    await axios.delete(`/quadro/node/${nodeId}`);
    carregarDados();
  } catch (error) {
    console.error("⚠️ ERRO REAL DO LARAVEL:", error.response?.data?.message);
    carregarDados();
  }
};

const startDrag = (event, node) => {
  draggedNode = node;
  offset.x = event.clientX - node.x;
  offset.y = event.clientY - node.y;
};

const onDrag = (event) => {
  if (draggedNode) {
    draggedNode.x = event.clientX - offset.x;
    draggedNode.y = event.clientY - offset.y;
  }
};

const stopDrag = () => {
  if (draggedNode) {
    atualizarNode(draggedNode);
    draggedNode = null;
  }
};

onMounted(() => {
  carregarDados();
});
</script>

<style scoped>
.post-it { 
  padding: 10px; 
  border-radius: 5px;
  box-shadow: 2px 2px 10px rgba(0,0,0,0.3);
  min-width: 200px;
  width: fit-content;
  display: flex;
  flex-direction: column;
}

.top-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 5px;
}

.drag-handle {
  background: rgba(0,0,0,0.15);
  color: inherit; 
  font-size: 0.75em;
  text-align: center;
  cursor: grab;
  padding: 2px 10px;
  border-radius: 3px;
  user-select: none;
  flex-grow: 1;
  margin-right: 5px;
}
.drag-handle:active {
  cursor: grabbing;
}

.delete-btn {
  background: transparent;
  border: none;
  color: inherit; 
  opacity: 0.7;
  cursor: pointer;
  font-weight: bold;
  font-size: 1em;
}
.delete-btn:hover {
  opacity: 1;
  color: #e74c3c; 
}

.post-it-titulo {
  font-weight: bold;
  border: none;
  background: transparent;
  border-bottom: 1px solid rgba(128,128,128,0.3);
  margin-bottom: 5px;
  outline: none;
  font-size: 1em;
  color: inherit; 
  resize: both;
  min-width: 180px;
}

.post-it-conteudo {
  border: none;
  background: transparent;
  resize: both;
  outline: none;
  font-size: 0.85em;
  color: inherit; 
  min-height: 80px;
  min-width: 180px;
  font-family: inherit;
}

::placeholder {
  color: inherit;
  opacity: 0.6;
}

.post-it-titulo:focus, .post-it-conteudo:focus {
  background: rgba(128,128,128,0.1);
}
</style>