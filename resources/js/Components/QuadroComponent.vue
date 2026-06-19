<template>
  <div class="quadro-container" 
       :class="{ 'arrastando-linha': ligacaoEmProgresso }"
       @mousemove="onMouseMoveGlobal" 
       @mouseup="onMouseUpGlobal"
       @mousedown.self="limparSelecao"
       style="width: 100vw; height: 100vh; background: #2c3e50; position: relative; overflow: hidden;">
    

    <svg style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 0;">
      
  
      <g v-for="edge in edges" :key="edge.id"
         style="pointer-events: stroke; cursor: grab;"
         @mousedown.stop.prevent="pegarCaboExistente(edge, $event)"
         @mouseenter="hoverEdge = edge.id"
         @mouseleave="hoverEdge = null">


        <path :d="calcularCaminhoCurvo(edge.source_id, edge.source_port, edge.target_id, edge.target_port)"
              fill="none" stroke="transparent" stroke-width="20" stroke-linecap="round" />

 
        <path :d="calcularCaminhoCurvo(edge.source_id, edge.source_port, edge.target_id, edge.target_port)"
              fill="none" 
              :stroke="hoverEdge === edge.id ? '#e74c3c' : '#ecf0f1'" 
              :stroke-width="hoverEdge === edge.id ? 5 : 3" 
              stroke-linecap="round"
              style="transition: stroke 0.2s ease, stroke-width 0.2s ease;" />
      </g>

      <path v-if="ligacaoEmProgresso"
            :d="calcularCaminhoEmProgresso()"
            fill="none" 
            stroke="#f39c12" 
            stroke-width="3" 
            stroke-dasharray="5,5" 
            stroke-linecap="round" />
    </svg>

    <button @click="criarNode" style="
      position: absolute; 
      top: 20px; 
      left: 20px;
      z-index: 9999;
      padding: 10px 15px;
      cursor: pointer; 
      font-weight: bold;
      border-radius: 5px;
      background: #5e90ad; 
      color: white;
      border: solid 2px #CADACA;
      box-shadow: 2px 2px 5px rgba(0,0,0,0.3);
      transition: background 0.3s ease;">
      + Nova Nota
    </button>

    <button @click="LimparTela" style="
      position: absolute; 
      top: 20px; 
      left: 160px;
      z-index: 9999;
      padding: 10px 15px;
      cursor: pointer; 
      font-weight: bold;
      border-radius: 5px;
      background: #000103; 
      color: white;
      border: solid 2px #CADACA;
      box-shadow: 2px 2px 5px rgba(0,0,0,0.3);
      transition: background 0.3s ease;">
      Limpar 🗑️
    </button>

    <div v-for="node in nodes" :key="node.id" 
         class="node-wrapper"
         :class="{ 'selecionado': nodeSelecionado === node.id }"
         @mousedown="selecionarNode(node)" 
         :style="{ 
            left: node.x + 'px', 
            top: node.y + 'px', 
            zIndex: node.zIndex || 1,
            position: 'absolute'
         }">
      
      <div class="conexao-ponto top" @mousedown.stop.prevent="iniciarLigacao(node.id, 'top', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'top')"></div>
      <div class="conexao-ponto right" @mousedown.stop.prevent="iniciarLigacao(node.id, 'right', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'right')"></div>
      <div class="conexao-ponto bottom" @mousedown.stop.prevent="iniciarLigacao(node.id, 'bottom', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'bottom')"></div>
      <div class="conexao-ponto left" @mousedown.stop.prevent="iniciarLigacao(node.id, 'left', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'left')"></div>

      <div class="post-it"
           :id="'node-' + node.id"
           :style="{ 
              width: node.largura ? node.largura + 'px' : '200px', 
              height: node.altura ? node.altura + 'px' : '150px',
              backgroundColor: node.cor || '#f1c40f',
              color: corDoTexto(node.cor || '#f1c40f'),
           }">

        <div class="top-bar">
          <div class="drag-handle" @mousedown.stop.prevent="startDrag($event, node)">
            ⠿ Mover
          </div>
          <button class="delete-btn" @click.stop="deletarNode(node.id)">✕</button>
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

  </div>
</template>

<script setup>
import { ref, onMounted, nextTick } from 'vue';
import axios from 'axios';

const nodes = ref([]);
const edges = ref([]); 

let draggedNode = null;
let offset = { x: 0, y: 0 };
let zIndexGlobal = 1;
let resizeObserver = null;
let resizeTimeout = null; 

const nodeSelecionado = ref(null);
const ligacaoEmProgresso = ref(null); 
const hoverEdge = ref(null); 
const mouseX = ref(0);
const mouseY = ref(0);

const LimparTela = async () => {
  if (confirm("Tem certeza que deseja limpar o quadro? Esta ação não pode ser desfeita.")) {
    try {
      await axios.post('/quadro/limpar');
      nodes.value = [];
      edges.value = [];
    } catch (error) {
      console.error("Erro ao limpar o quadro:", error);
    }
  }
};

const getPosicaoPorta = (nodeId, port) => {
  const node = nodes.value.find(n => n.id == nodeId);
  if (!node) return { x: 0, y: 0 };
  
  const w = node.largura || 200;
  const h = node.altura || 150;
  
  switch(port) {
    case 'top': return { x: node.x + w/2, y: node.y };
    case 'bottom': return { x: node.x + w/2, y: node.y + h };
    case 'left': return { x: node.x, y: node.y + h/2 };
    case 'right': return { x: node.x + w, y: node.y + h/2 };
    default: return { x: node.x, y: node.y };
  }
};

const desenharCurva = (x1, y1, p1, x2, y2, p2) => {
  const curvatura = 80; 
  
  let cx1 = x1, cy1 = y1, cx2 = x2, cy2 = y2;
  
  if (p1 === 'top') cy1 -= curvatura;
  if (p1 === 'bottom') cy1 += curvatura;
  if (p1 === 'left') cx1 -= curvatura;
  if (p1 === 'right') cx1 += curvatura;

  if (p2 === 'top') cy2 -= curvatura;
  if (p2 === 'bottom') cy2 += curvatura;
  if (p2 === 'left') cx2 -= curvatura;
  if (p2 === 'right') cx2 += curvatura;

  return `M ${x1} ${y1} C ${cx1} ${cy1}, ${cx2} ${cy2}, ${x2} ${y2}`;
};

const calcularCaminhoCurvo = (sourceId, sourcePort, targetId, targetPort) => {
  const p1 = getPosicaoPorta(sourceId, sourcePort);
  const p2 = getPosicaoPorta(targetId, targetPort);
  return desenharCurva(p1.x, p1.y, sourcePort, p2.x, p2.y, targetPort);
};

const calcularCaminhoEmProgresso = () => {
  if (!ligacaoEmProgresso.value) return '';
  const p1 = getPosicaoPorta(ligacaoEmProgresso.value.sourceId, ligacaoEmProgresso.value.sourcePort);
  return desenharCurva(p1.x, p1.y, ligacaoEmProgresso.value.sourcePort, mouseX.value, mouseY.value, null);
};

const iniciarLigacao = (nodeId, port, event) => {
  ligacaoEmProgresso.value = {
    sourceId: nodeId,
    sourcePort: port
  };
  mouseX.value = event.clientX;
  mouseY.value = event.clientY;
};

const finalizarLigacao = async (nodeId, port) => {
  if (ligacaoEmProgresso.value && ligacaoEmProgresso.value.sourceId !== nodeId) {
    const novaEdge = {
      id: 'temp_edge_' + Date.now(),
      source_id: ligacaoEmProgresso.value.sourceId,
      source_port: ligacaoEmProgresso.value.sourcePort,
      target_id: nodeId,
      target_port: port
    };
    
    edges.value.push(novaEdge);
    
    try {
      const resposta = await axios.post('/quadro/edge', novaEdge);
      const idReal = resposta.data.edge?.id; 
      if (idReal) {
        const edgeGuardada = edges.value.find(e => e.id === novaEdge.id);
        if (edgeGuardada) edgeGuardada.id = idReal;
      }
    } catch (error) {
      console.error("Erro ao criar ligação:", error);
      edges.value = edges.value.filter(e => e.id !== novaEdge.id); 
    }
  }
  ligacaoEmProgresso.value = null; 
};

const deletarEdge = async (edgeId) => {
  if (String(edgeId).startsWith('temp_')) return; 

  edges.value = edges.value.filter(e => e.id !== edgeId);
  hoverEdge.value = null;

  try {
    await axios.delete(`/quadro/edge/${edgeId}`);
  } catch (error) {
    console.error("Erro ao deletar ligação:", error);
    carregarDados(); 
  }
};

const pegarCaboExistente = (edge, event) => {
  deletarEdge(edge.id);

  ligacaoEmProgresso.value = {
    sourceId: edge.source_id,
    sourcePort: edge.source_port
  };
  mouseX.value = event.clientX;
  mouseY.value = event.clientY;
};

const limparSelecao = () => {
  nodeSelecionado.value = null;
};

const selecionarNode = (node) => {
  nodeSelecionado.value = node.id;
  zIndexGlobal++;
  node.zIndex = zIndexGlobal;
};

const corDoTexto = (hexCor) => {
  if (!hexCor) return '#000000';
  const hex = hexCor.replace('#', '');
  const r = parseInt(hex.substring(0, 2), 16);
  const g = parseInt(hex.substring(2, 4), 16);
  const b = parseInt(hex.substring(4, 6), 16);
  const luminosidade = ((r * 299) + (g * 587) + (b * 114)) / 1000;
  return luminosidade > 128 ? '#000000' : '#ffffff';
};

const setupResizeObserver = () => {
  if (resizeObserver) resizeObserver.disconnect();
  resizeObserver = new ResizeObserver((entries) => {
    for (let entry of entries) {
      const nodeId = entry.target.id.replace('node-', '');
      const node = nodes.value.find(n => n.id == nodeId);
      if (node) {
        const novaLargura = entry.target.offsetWidth;
        const novaAltura = entry.target.offsetHeight;
        if (node.largura !== novaLargura || node.altura !== novaAltura) {
           node.largura = novaLargura;
           node.altura = novaAltura;
           if (!draggedNode && !String(node.id).startsWith('temp_')) {
             clearTimeout(resizeTimeout);
             resizeTimeout = setTimeout(() => atualizarNode(node), 500); 
           }
        }
      }
    }
  });
  document.querySelectorAll('.post-it').forEach(el => resizeObserver.observe(el));
};

const carregarDados = async () => {
  const response = await axios.get('/quadro/dados');
  nodes.value = response.data.nodes;
  edges.value = response.data.edges || []; 
  nextTick(() => { setupResizeObserver(); });
};

const criarNode = async () => {
  const idTemporario = 'temp_' + Date.now();
  const novoNode = {
    id: idTemporario, 
    titulo: "Nova Ideia",
    conteudo: "Clique para editar o texto...",
    cor: "#f1c40f",
    x: Math.floor(Math.random() * 400) + 100,
    y: Math.floor(Math.random() * 300) + 100,
    largura: 200,
    altura: 150,
    zIndex: ++zIndexGlobal
  };
  nodes.value.push(novoNode);
  nextTick(() => { setupResizeObserver(); });
  try {
    const resposta = await axios.post('/quadro/node', novoNode);
    if (resposta.data.node?.id) {
        const nodeEncontrado = nodes.value.find(n => n.id === idTemporario);
        if(nodeEncontrado) nodeEncontrado.id = resposta.data.node.id;
        nextTick(() => { setupResizeObserver(); });
    }
  } catch (error) {
    nodes.value = nodes.value.filter(n => n.id !== idTemporario);
  }
};

const atualizarNode = async (node) => {
  if (String(node.id).startsWith('temp_')) return;
  try { await axios.put(`/quadro/node/${node.id}`, node); } catch (error) { console.error(error); }
};

const deletarNode = async (nodeId) => {
  nodes.value = nodes.value.filter(n => n.id !== nodeId);
  edges.value = edges.value.filter(e => e.source_id !== nodeId && e.target_id !== nodeId); 
  try { await axios.delete(`/quadro/node/${nodeId}`); } catch (error) { carregarDados(); }
};

const startDrag = (event, node) => {
  selecionarNode(node); 
  draggedNode = node;
  offset.x = event.clientX - node.x;
  offset.y = event.clientY - node.y;
};

const onMouseMoveGlobal = (event) => {
  if (draggedNode) {
    draggedNode.x = event.clientX - offset.x;
    draggedNode.y = event.clientY - offset.y;
  }
  if (ligacaoEmProgresso.value) {
    mouseX.value = event.clientX;
    mouseY.value = event.clientY;
  }
};

const onMouseUpGlobal = () => {
  if (draggedNode) {
    atualizarNode(draggedNode);
    draggedNode = null;
  }
  if (ligacaoEmProgresso.value) {
    ligacaoEmProgresso.value = null;
  }
};

onMounted(() => {
  carregarDados();
});
</script>

<style scoped>
.arrastando-linha * {
  user-select: none !important;
}

.node-wrapper {
  position: absolute;
}

.post-it { 
  padding: 10px; 
  border-radius: 5px;
  box-shadow: 2px 2px 10px rgba(0,0,0,0.3);
  display: flex;
  flex-direction: column;
  box-sizing: border-box; 
  
  resize: both; 
  overflow: hidden; 
  
  min-width: 200px;
  min-height: 150px;
  border: 2px solid transparent; 
  transition: box-shadow 0.2s;
}

.node-wrapper.selecionado .post-it {
  box-shadow: 0px 0px 0px 3px rgba(52, 152, 219, 0.6), 5px 5px 15px rgba(0,0,0,0.4);
}

.conexao-ponto {
  position: absolute;
  width: 14px;
  height: 14px;
  background: #3498db;
  border: 2px solid white;
  border-radius: 50%;
  cursor: crosshair;
  opacity: 0; 
  transition: opacity 0.2s, transform 0.1s;
  z-index: 10;
}

.node-wrapper:hover .conexao-ponto,
.node-wrapper.selecionado .conexao-ponto {
  opacity: 1;
}

.conexao-ponto:hover {
  transform: scale(1.5); 
  background: #f1c40f;
}


.conexao-ponto.top { top: -7px; left: calc(50% - 7px); }
.conexao-ponto.bottom { bottom: -7px; left: calc(50% - 7px); }
.conexao-ponto.left { top: calc(50% - 7px); left: -7px; }
.conexao-ponto.right { top: calc(50% - 7px); right: -7px; }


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
  width: 100%;
}

.post-it-conteudo {
  border: none;
  background: transparent;
  outline: none;
  font-size: 0.85em;
  color: inherit; 
  font-family: inherit;
  flex-grow: 1; 
  resize: none;
  width: 100%;
}

::placeholder {
  color: inherit;
  opacity: 0.6;
}

.post-it-titulo:focus, .post-it-conteudo:focus {
  background: rgba(128,128,128,0.1);
}

textarea::-webkit-resizer {
  display: none;
}
</style>