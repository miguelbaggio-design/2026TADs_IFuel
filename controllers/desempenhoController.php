<?php

require_once __DIR__ . '/abastecimentoController.php';

/**
 * Resume o desempenho de cada veículo a partir da lista de abastecimentos.
 *
 * Os abastecimentos são separados por veículo antes do cálculo, porque a média de consumo
 * só faz sentido entre abastecimentos consecutivos do mesmo carro.
 *
 * @param array $abastecimentos Linhas no formato do formulário: carro_id, km, litros, valor_gasto, data.
 * @param array $carros         Veículos com id, modelo e (opcional) tanque, a capacidade em litros.
 *
 * @return array Uma linha por veículo, na mesma ordem de $carros, com as chaves:
 *               carro_id, modelo, qtd_abastecimentos, litros_total, total_gasto,
 *               km_l, custo_km, autonomia_km (as três últimas são null quando não há dados suficientes).
 */
function desempenhoPorCarro(array $abastecimentos, array $carros): array
{
    $porCarro = [];
    foreach ($abastecimentos as $item) {
        if (!isset($item['carro_id']) || !is_scalar($item['carro_id'])) {
            continue;
        }
        $porCarro[(string) $item['carro_id']][] = $item;
    }

    $resultado = [];
    foreach ($carros as $carro) {
        if (!isset($carro['id'])) {
            continue;
        }

        $doCarro = $porCarro[(string) $carro['id']] ?? [];
        $metricas = metricasDoFormulario($doCarro, $carro['tanque'] ?? null);

        $litros = 0.0;
        $gasto = 0.0;
        foreach ($doCarro as $item) {
            $litros += campoNumerico($item, 'litros') ?? 0;
            $gasto += campoNumerico($item, 'valor_gasto') ?? 0;
        }

        $resultado[] = [
            'carro_id' => $carro['id'],
            'modelo' => $carro['modelo'] ?? '',
            'qtd_abastecimentos' => count($doCarro),
            'litros_total' => round($litros, 2),
            'total_gasto' => round($gasto, 2),
            'km_l' => $metricas['km_l'],
            'custo_km' => $metricas['custo_km'],
            'autonomia_km' => $metricas['autonomia_km'],
        ];
    }

    return $resultado;
}
