<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Node;
use App\Models\Edge;

class QuadroController extends Controller
{
    public function index()
    {
        $nodes = Node::all();
        $edges = Edge::all();

        return response()->json([

        'nodes' => $nodes,
        'edges' => $edges,
        ]);
    }



/////////////////////////////////////////////////////////////////////////
////////////////////////// NODES (Post-its)  ///////////////////////////
////////////////////////////////////////////////////////////////////////

    public function storeNode(Request $request)
    {
        $node = new Node();
        $node->titulo = $request->titulo;
        $node->conteudo = $request->conteudo;
        $node->x = $request->x;
        $node->y = $request->y;
        $node->largura = $request->largura;
        $node->altura = $request->altura;
        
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
        $node->x = $request->x;
        $node->y = $request->y;
        $node->cor = $request->cor;
        $node->largura = $request->largura;
        $node->altura = $request->altura;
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

    public function limparQuadro()
    {
        Edge::query()->delete();
        Node::query()->delete();
        return response()->json(['message' => 'Quadro limpo com sucesso']);
    }




///////////////////////////////////////////////////////////////////////////
/////////////////////////////// LIGAÇÕES /////////////////////////////////
//////////////////////////////////////////////////////////////////////////

    
    public function storeEdge(Request $request)
{
    $edge = new Edge();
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
}