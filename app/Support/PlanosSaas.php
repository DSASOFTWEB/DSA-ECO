<?php

namespace App\Support;

/**
 * Planos de assinatura do SaaS exibidos no site e escolhidos no
 * autocadastro. O preço vira a mensalidade da licença da empresa quando o
 * teste grátis acaba (LicencaService::iniciarTeste). Os módulos aqui são
 * descritivos (vitrine) — ainda não há bloqueio de módulo por plano.
 */
class PlanosSaas
{
    /**
     * Valor nulo = "preço a consultar": a empresa entra no teste sem
     * mensalidade e o super admin combina e define o valor depois.
     *
     * @return array<string, array{nome: string, valor: ?float, destaque: bool, resumo: string, inclui: list<string>}>
     */
    public static function todos(): array
    {
        return [
            'prata' => [
                'nome' => 'Prata',
                'valor' => 49.99,
                'destaque' => false,
                'resumo' => 'O essencial para controlar sócios e a portaria.',
                'inclui' => [
                    'Clientes, dependentes e planos',
                    'Contratos e mensalidades automáticas',
                    'Cobrança por Pix e WhatsApp',
                    'Carteirinha digital com QR',
                    'Controle de acesso por QR/catraca',
                ],
            ],
            'bronze' => [
                'nome' => 'Bronze',
                'valor' => 64.99,
                'destaque' => true,
                'resumo' => 'Para quem também vende e controla o caixa.',
                'inclui' => [
                    'Tudo do plano Prata',
                    'PDV com venda de produtos e entradas',
                    'Abertura e fechamento de caixa',
                    'Estoque e fornecedores',
                    'Financeiro: contas a pagar e receber',
                ],
            ],
            'ouro' => [
                'nome' => 'Ouro',
                'valor' => null, // preço a consultar — o super admin define na licença

                'destaque' => false,
                'resumo' => 'O parque completo, do restaurante à nota fiscal.',
                'inclui' => [
                    'Tudo do plano Bronze',
                    'Pousada: quartos, reservas e café da manhã',
                    'Restaurante: mesas e comandas',
                    'Emissão de NFC-e e NFS-e',
                    'Relatórios gerenciais completos',
                ],
            ],
        ];
    }

    public static function existe(?string $chave): bool
    {
        return $chave !== null && array_key_exists($chave, self::todos());
    }

    public static function nome(?string $chave): ?string
    {
        return self::todos()[$chave]['nome'] ?? null;
    }

    public static function valor(?string $chave): ?float
    {
        return self::todos()[$chave]['valor'] ?? null;
    }

    /** Menor preço publicado (para o "a partir de" do site). */
    public static function menorValor(): ?float
    {
        $valores = array_filter(array_column(self::todos(), 'valor'));

        return $valores ? min($valores) : null;
    }
}
