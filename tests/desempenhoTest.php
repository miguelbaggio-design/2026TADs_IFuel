<?php

/**
 * Testes de controllers/desempenhoController.php (desempenhoPorCarro).
 *
 * Como executar (na raiz do projeto):
 *   php tests/desempenhoTest.php
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../controllers/desempenhoController.php';

function carrosDeTeste(): array
{
    return [
        ['id' => 1, 'modelo' => 'Onix', 'tanque' => 50],
        ['id' => 2, 'modelo' => 'Gol', 'tanque' => 40],
        ['id' => 3, 'modelo' => 'Strada'],
    ];
}

/**
 * Abastecimentos de dois carros misturados (e alguns registros que devem ser ignorados).
 *
 * Carro 1: 1000 -> 1300 (20 L) -> 1700 (40 L)  => 700 km / 60 L = 11,67 km/l ; R$ 340 / 700 km = 0,49
 * Carro 2: 5000 -> 5200 (20 L)                 => 200 km / 20 L = 10 km/l    ; R$ 120 / 200 km = 0,60
 * Se os carros fossem calculados juntos, os odômetros se misturariam e o resultado seria outro.
 */
function abastecimentosDeTeste(): array
{
    return [
        ['carro_id' => 1, 'km' => '1000', 'litros' => '30', 'valor_gasto' => '150', 'data' => '2026-10-01'],
        ['carro_id' => 2, 'km' => '5000', 'litros' => '10', 'valor_gasto' => '60', 'data' => '2026-10-02'],
        ['carro_id' => '1', 'km' => '1300', 'litros' => '20', 'valor_gasto' => '120', 'data' => '2026-10-10'],
        ['carro_id' => 99, 'km' => '10', 'litros' => '10', 'valor_gasto' => '10', 'data' => '2026-10-11'],
        ['carro_id' => 2, 'km' => '5200', 'litros' => '20', 'valor_gasto' => '120', 'data' => '2026-10-12'],
        ['km' => '1', 'litros' => '1', 'valor_gasto' => '1'],
        ['carro_id' => 1, 'km' => '1700', 'litros' => '40', 'valor_gasto' => '220', 'data' => '2026-10-20'],
    ];
}

function linhaDoCarro(array $resultado, int $id): array
{
    foreach ($resultado as $linha) {
        if ($linha['carro_id'] === $id) {
            return $linha;
        }
    }
    throw new RuntimeException("Carro $id nao encontrado no resultado");
}

teste('retorna uma linha por veiculo, na ordem da lista de carros', function () {
    $r = desempenhoPorCarro(abastecimentosDeTeste(), carrosDeTeste());

    esperar([1, 2, 3], array_column($r, 'carro_id'), 'ids na ordem');
    esperar(['Onix', 'Gol', 'Strada'], array_column($r, 'modelo'), 'modelos na ordem');
});

teste('calcula as metricas de cada veiculo separadamente', function () {
    $r = desempenhoPorCarro(abastecimentosDeTeste(), carrosDeTeste());

    $onix = linhaDoCarro($r, 1);
    esperar(11.67, $onix['km_l'], 'km/l do carro 1');
    esperar(0.49, $onix['custo_km'], 'custo/km do carro 1');
    esperar(583.5, $onix['autonomia_km'], 'autonomia do carro 1 (tanque 50 L)');

    $gol = linhaDoCarro($r, 2);
    esperar(10.0, $gol['km_l'], 'km/l do carro 2');
    esperar(0.6, $gol['custo_km'], 'custo/km do carro 2');
    esperar(400.0, $gol['autonomia_km'], 'autonomia do carro 2 (tanque 40 L)');
});

teste('soma quantidade, litros e gasto de cada veiculo', function () {
    $r = desempenhoPorCarro(abastecimentosDeTeste(), carrosDeTeste());

    $onix = linhaDoCarro($r, 1);
    esperar(3, $onix['qtd_abastecimentos'], 'qtd do carro 1');
    esperar(90.0, $onix['litros_total'], 'litros do carro 1');
    esperar(490.0, $onix['total_gasto'], 'gasto do carro 1');

    $gol = linhaDoCarro($r, 2);
    esperar(2, $gol['qtd_abastecimentos'], 'qtd do carro 2');
    esperar(30.0, $gol['litros_total'], 'litros do carro 2');
    esperar(180.0, $gol['total_gasto'], 'gasto do carro 2');
});

teste('veiculo sem abastecimentos tem zeros e metricas nulas', function () {
    $strada = linhaDoCarro(desempenhoPorCarro(abastecimentosDeTeste(), carrosDeTeste()), 3);

    esperar(0, $strada['qtd_abastecimentos'], 'quantidade');
    esperar(0.0, $strada['litros_total'], 'litros');
    esperar(0.0, $strada['total_gasto'], 'gasto');
    esperar(null, $strada['km_l'], 'km_l');
    esperar(null, $strada['custo_km'], 'custo_km');
    esperar(null, $strada['autonomia_km'], 'autonomia_km');
});

teste('veiculo com um unico abastecimento nao tem media ainda', function () {
    $r = desempenhoPorCarro(
        [['carro_id' => 3, 'km' => '100', 'litros' => '10', 'valor_gasto' => '60']],
        carrosDeTeste()
    );

    $strada = linhaDoCarro($r, 3);
    esperar(1, $strada['qtd_abastecimentos'], 'quantidade');
    esperar(null, $strada['km_l'], 'km_l');
});

teste('sem capacidade de tanque a autonomia fica nula, mas a media continua', function () {
    $carros = [['id' => 2, 'modelo' => 'Gol']];

    $gol = linhaDoCarro(desempenhoPorCarro(abastecimentosDeTeste(), $carros), 2);

    esperar(10.0, $gol['km_l'], 'km_l');
    esperar(null, $gol['autonomia_km'], 'autonomia_km');
});

teste('ignora valores invalidos nos totais e registros com carro_id inesperado', function () {
    $r = desempenhoPorCarro([
        ['carro_id' => 3, 'km' => 'abc', 'litros' => '5', 'valor_gasto' => 'x'],
        ['carro_id' => ['3'], 'km' => '1', 'litros' => '1', 'valor_gasto' => '1'],
    ], carrosDeTeste());

    $strada = linhaDoCarro($r, 3);
    esperar(1, $strada['qtd_abastecimentos'], 'quantidade');
    esperar(5.0, $strada['litros_total'], 'litros (so o valor numerico)');
    esperar(0.0, $strada['total_gasto'], 'gasto (valor invalido ignorado)');
});

teste('listas vazias retornam resultado vazio ou veiculos zerados', function () {
    esperar([], desempenhoPorCarro([], []), 'sem carros e sem abastecimentos');
    esperar([], desempenhoPorCarro(abastecimentosDeTeste(), []), 'sem carros');

    $r = desempenhoPorCarro([], carrosDeTeste());
    esperar(3, count($r), 'um resultado por carro mesmo sem abastecimentos');
    esperar(0, $r[0]['qtd_abastecimentos'], 'quantidade do primeiro');
});

executarTestes();
