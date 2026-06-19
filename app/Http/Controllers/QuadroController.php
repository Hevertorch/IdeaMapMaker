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



    public function storeNode(Request $request)
    {
        $node = new Node();
        $node->titulo = $request->titulo;
        $node->conteudo = $request->conteudo;
        $node->x = $request->x;
        $node->y = $request->y;
        
        if ($request->has('cor')) {
            $node->cor = $request->cor; 
        }
        
        $node->save();
        return response()->json(['message' => 'Node criado com sucesso']);
    }



    public function storeEdge(Request $request)
    {
        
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
        $node->save();
        return response()->json(['message' => 'Node atualizado com sucesso']);

    }



    public function destroyNode(Request $request, $id)
    {
    
    }


}
