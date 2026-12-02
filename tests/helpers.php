<?php

/**
 * Mini-framework de testes (sem dependências externas) usado pelos arquivos tests/*Test.php.
 *
 * Uso nos testes:
 *   require_once __DIR__ . '/helpers.php';
 *   teste('descrição', function () { esperar($esperado, $atual, 'o que está sendo conferido'); });
 *   executarTestes();
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Os testes devem ser executados pela linha de comando.');
}

// Qualquer aviso/notice do PHP durante um teste (ex.: "Array to string conversion") vira falha.
set_error_handler(function ($nivel, $mensagem, $arquivo, $linha) {
    throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
});

$testes = [];

function teste(string $nome, callable $corpo): void
{
    global $testes;
    $testes[$nome] = $corpo;
}

function esperar($esperado, $atual, string $descricao): void
{
    $comparaComoNumero = (is_float($esperado) || is_float($atual))
        && is_numeric($esperado)
        && is_numeric($atual);

    $iguais = $comparaComoNumero
        ? abs($esperado - $atual) < 0.000001
        : $esperado === $atual;

    if (!$iguais) {
        throw new RuntimeException(sprintf(
            '%s: esperado %s, recebido %s',
            $descricao,
            var_export($esperado, true),
            var_export($atual, true)
        ));
    }
}

function executarTestes(): void
{
    global $testes;
    $falhas = 0;

    foreach ($testes as $nome => $corpo) {
        try {
            $corpo();
            echo "  [OK]    $nome\n";
        } catch (Throwable $e) {
            $falhas++;
            echo "  [FALHA] $nome\n          " . $e->getMessage() . "\n";
        }
    }

    echo "\n" . count($testes) . " testes, $falhas falha(s)\n";
    exit($falhas > 0 ? 1 : 0);
}
