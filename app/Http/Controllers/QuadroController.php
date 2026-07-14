<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Node;
use App\Models\Desenho;
use App\Models\Edge;
use App\Models\Quadro;

class QuadroController extends Controller
{
    public function index($codigo)
    {
        $quadro = Quadro::where('codigo', $codigo)->firstOrFail();

        // Pega apenas as coisas DESSA url
        $nodes = Node::where('quadro_id', $quadro->id)->get();
        $edges = Edge::where('quadro_id', $quadro->id)->get();
        $desenhos = Desenho::where('quadro_id', $quadro->id)->get();

        return response()->json([
            'nodes' => $nodes,
            'edges' => $edges,
            'desenhos' => $desenhos,
        ]);
    }

    public function destroyQuadro($codigo)
    {
        $quadro = Quadro::where('codigo', $codigo)->firstOrFail();

        // 1. Apaga todo o conteúdo relacionado ao quadro para não deixar dados órfãos
        Edge::where('quadro_id', $quadro->id)->delete();
        Node::where('quadro_id', $quadro->id)->delete();
        Desenho::where('quadro_id', $quadro->id)->delete();
        
        // 2. Apaga o próprio quadro
        $quadro->delete();
        
        return response()->json(['message' => 'Mapa deletado definitivamente']);
    }

    /////////////////////////////////////////////////////////////////////////
    //////////////////////////       NODES       ///////////////////////////
    ////////////////////////////////////////////////////////////////////////

    public function storeNode(Request $request, $codigo)
    {
        $quadro = Quadro::where('codigo', $codigo)->firstOrFail();

        $node = new Node();
        $node->quadro_id = $quadro->id; // Vincula ao Quadro atual
        $node->titulo = $request->titulo;
        $node->conteudo = $request->conteudo;
        
        // CORREÇÃO: Forçando os valores a serem inteiros para o PostgreSQL não falhar
        $node->x = (int) round($request->x);
        $node->y = (int) round($request->y);
        $node->largura = (int) round($request->largura);
        $node->altura = (int) round($request->altura);
        
        if ($request->has('cor')) {
            $node->cor = $request->cor; 
        }
        
        $node->save();
        
        return response()->json([
            'message' => 'Node criado com sucesso',
            'node' => $node            
        ]);
    }

    public function updateNode(Request $request, $id)
    {
        $node = Node::find($id);
        if (!$node) {
            return response()->json(['message' => 'Node não encontrado'], 404);
        }
        $node->titulo = $request->titulo;
        $node->conteudo = $request->conteudo;
        $node->cor = $request->cor;
        
        // CORREÇÃO: Forçando os valores a serem inteiros também no update
        $node->x = (int) round($request->x);
        $node->y = (int) round($request->y);
        $node->largura = (int) round($request->largura);
        $node->altura = (int) round($request->altura);
        
        $node->save();
        
        return response()->json(['message' => 'Node atualizado com sucesso']);
    }

    public function destroyNode($id)
    {
        $node = Node::find($id);
        if (!$node) {
            return response()->json(['message' => 'Node não encontrado'], 404);
        }
        $node->delete();
        
        return response()->json(['message' => 'Node deletado com sucesso']);
    }

    public function limparQuadro($codigo)
    {
        $quadro = Quadro::where('codigo', $codigo)->firstOrFail();

        // Apaga apenas os itens deste link em específico!
        Edge::where('quadro_id', $quadro->id)->delete();
        Node::where('quadro_id', $quadro->id)->delete();
        Desenho::where('quadro_id', $quadro->id)->delete();
        
        return response()->json(['message' => 'Quadro limpo com sucesso']);
    }

    ///////////////////////////////////////////////////////////////////////////
    /////////////////////////////// LIGAÇÕES /////////////////////////////////
    //////////////////////////////////////////////////////////////////////////

    public function storeEdge(Request $request, $codigo)
    {
        $quadro = Quadro::where('codigo', $codigo)->firstOrFail();

        $edge = new Edge();
        $edge->quadro_id = $quadro->id; // Vincula ao Quadro atual
        $edge->source_id = $request->source_id;
        $edge->source_port = $request->source_port;
        $edge->target_id = $request->target_id;
        $edge->target_port = $request->target_port;
        $edge->save();

        return response()->json(['message' => 'Ligação criada', 'edge' => $edge]);
    }

    public function destroyEdge($id)
    {
        $edge = Edge::find($id);
        if ($edge) {
            $edge->delete();
        }
        return response()->json(['message' => 'Ligação apagada com sucesso']);
    }

    ///////////////////////////////////////////////////////////////////////////
    /////////////////////////////// Desenho /////////////////////////////////
    //////////////////////////////////////////////////////////////////////////

    public function storeDesenho(Request $request, $codigo)
    {
        $quadro = Quadro::where('codigo', $codigo)->firstOrFail();

        $desenho = new Desenho();
        $desenho->quadro_id = $quadro->id; // Vincula ao Quadro atual
        $desenho->cor = $request->cor;
        $desenho->points = $request->points; 
        $desenho->save();

        return response()->json(['message' => 'Desenho criado', 'desenho' => $desenho]);
    }

    public function destroyDesenho($id)
    {
        $desenho = Desenho::find($id);
        if ($desenho) {
            $desenho->delete();
        }
        return response()->json(['message' => 'Desenho apagado com sucesso']);
    }
}