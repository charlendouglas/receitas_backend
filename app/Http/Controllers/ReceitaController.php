<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Receita;

class ReceitaController extends Controller
{
    // Gera a receita usando Hugging Face Chat API
    public function gerar(Request $request)
    {
        $ingredientes = $request->input('ingredientes');

        if (!$ingredientes || count($ingredientes) === 0) {
            return response()->json(['erro' => 'Nenhum ingrediente fornecido'], 400);
        }

        // Transformar ingredientes em texto
        $textoIngredientes = collect($ingredientes)
            ->map(fn($i) => "{$i['quantidade']} {$i['unidade']} de {$i['alimento']}")
            ->implode(", ");

        $prompt = "Crie uma receita deliciosa usando apenas estes ingredientes: $textoIngredientes";

        $token = env('HUGGINGFACE_TOKEN'); // Coloque seu token no .env

        try {
            $response = Http::timeout(30)->withHeaders([
                'Authorization' => "Bearer $token",
                'Content-Type' => 'application/json',
            ])->post('https://router.huggingface.co/v1/chat/completions', [
                'model' => 'deepseek-ai/DeepSeek-V3.1-Terminus', // modelo que entende português
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'max_tokens' => 1000,
                'temperature' => 0.7,
                'stream' => false
            ]);

            $resultadoIA = $response->json();

            // Pega a resposta do modelo
            $receita = $resultadoIA['choices'][0]['message']['content'] ?? null;

            // Fallback se não houver resposta
            if (!$receita) {
                $receita = "Aqui está uma sugestão de receita usando: $textoIngredientes.";
            }

            return response()->json(['receita' => $receita]);

        } catch (\Exception $e) {
            // Fallback se API falhar
            $receita = "Não foi possível gerar a receita. Aqui está uma sugestão usando: $textoIngredientes.";
            return response()->json(['receita' => $receita]);
        }
    }

    // Salva a receita no banco
    public function salvar(Request $request)
    {
        $ingredientes = $request->input('ingredientes');
        $conteudo = $request->input('receita');

        if (!$conteudo) {
            return response()->json(['erro' => 'Receita vazia'], 400);
        }

        $receita = new Receita();
        $receita->ingredientes = $ingredientes ? json_encode($ingredientes) : null;
        $receita->conteudo = $conteudo;
        $receita->save();

        return response()->json(['status' => 'ok', 'id' => $receita->id]);
    }
}


