<?php

/**
 * Regras de negócio do registro de abastecimento (views/formAbastecimento.php).
 */

/**
 * Valida os dados enviados pelo formulário de abastecimento.
 *
 * Retorna um array de mensagens de erro indexado pelo nome do campo
 * (carro_id, data, km, valor_gasto, litros). Array vazio = dados válidos.
 *
 * @param array          $entrada  Dados do formulário (normalmente $_POST).
 * @param float|int|null $ultimoKm Última quilometragem registrada do veículo.
 *                                 Quando informada, a nova quilometragem precisa ser maior.
 * @param string|null    $hoje     Data de hoje no formato Y-m-d (padrão: data atual do servidor).
 */
function validarAbastecimento(array $entrada, $ultimoKm = null, ?string $hoje = null): array
{
    $erros = [];
    $hoje = $hoje ?? date('Y-m-d');

    $carroId = filter_var($entrada['carro_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($carroId === false) {
        $erros['carro_id'] = 'Selecione um veículo.';
    }

    $data = $entrada['data'] ?? null;
    if (!abastecimentoDataValida($data)) {
        $erros['data'] = 'Informe uma data válida.';
    } elseif ($data > $hoje) {
        $erros['data'] = 'A data do abastecimento não pode ser futura.';
    }

    $km = $entrada['km'] ?? null;
    if (!is_numeric($km) || $km < 0) {
        $erros['km'] = 'Informe uma quilometragem válida (maior ou igual a zero).';
    } elseif (is_numeric($ultimoKm) && $km <= $ultimoKm) {
        $erros['km'] = 'A quilometragem deve ser maior que a última registrada ('
            . number_format($ultimoKm, 0, ',', '.') . ' km).';
    }

    $valor = $entrada['valor_gasto'] ?? null;
    if (!is_numeric($valor) || $valor <= 0) {
        $erros['valor_gasto'] = 'Informe o valor gasto (maior que zero).';
    }

    // Os litros são opcionais no formulário, mas se vierem preenchidos precisam ser válidos.
    $litros = $entrada['litros'] ?? null;
    if ($litros !== null && $litros !== '' && (!is_numeric($litros) || $litros <= 0)) {
        $erros['litros'] = 'Os litros abastecidos devem ser maiores que zero.';
    }

    return $erros;
}

/**
 * Retorna a maior quilometragem registrada para um veículo, ou null se ele
 * ainda não tiver abastecimentos.
 *
 * @param array $abastecimentos Lista de abastecimentos com as chaves 'carro_id' e 'km'.
 * @param mixed $carroId        Identificador do veículo.
 */
function ultimoKmDoCarro(array $abastecimentos, $carroId): ?float
{
    if (!is_scalar($carroId)) {
        return null;
    }

    $ultimo = null;

    foreach ($abastecimentos as $item) {
        if (!isset($item['carro_id'], $item['km']) || !is_numeric($item['km'])) {
            continue;
        }
        if ((string) $item['carro_id'] !== (string) $carroId) {
            continue;
        }
        $km = (float) $item['km'];
        if ($ultimo === null || $km > $ultimo) {
            $ultimo = $km;
        }
    }

    return $ultimo;
}

/**
 * Confere se o valor é uma data real no formato Y-m-d (ex.: rejeita 2026-02-30).
 */
function abastecimentoDataValida($data): bool
{
    if (!is_string($data)) {
        return false;
    }

    $objeto = DateTime::createFromFormat('Y-m-d', $data);

    return $objeto !== false && $objeto->format('Y-m-d') === $data;
}
