<?php declare(strict_types=1) ?>
<?php
/**
 * Página de privacidade (RF-04). Variáveis recebidas do PageController:
 *
 * @var int $retentionDays
 */
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacidade</title>
</head>
<body>
    <header>
        <h1>Apito</h1>
        <p>Canal de denúncias</p>
    </header>

    <main>
        <h2>Privacidade</h2>

        <section>
            <h3>O que guardamos</h3>
            <p>
                Categoria, datas, status e a descrição da denúncia. Nome e e-mail, só se você escolher se identificar.
                Mensagens trocadas com a equipe e anexos (só imagens JPG e PNG, regravadas sem metadados).
            </p>
        </section>

        <section>
            <h3>O que nunca guardamos</h3>
            <p>
                Seu endereço IP, seu navegador e qualquer vínculo entre você e a denúncia.
                Para limitar abusos, guardamos só um código irreversível da origem do acesso, que expira em poucos minutos.
            </p>
        </section>

        <section>
            <h3>Como protegemos</h3>
            <p>
                Descrição, nome, e-mail, mensagens e nomes dos anexos ficam criptografados no banco de dados.
                A senha de acompanhamento é guardada de forma irreversível: nem a equipe consegue lê-la.
            </p>
        </section>

        <section>
            <h3>Por quanto tempo</h3>
            <p>
                <?= e((string) $retentionDays) ?> dias depois de a denúncia ser encerrada, apagamos nome, e-mail, mensagens e anexos.
            </p>
        </section>

        <section>
            <h3>O que permanece</h3>
            <p>
                Categoria, datas, status e a descrição, que formam o registro histórico do caso.
                Se você quer total anonimato, não escreva seu nome nem outros dados pessoais na descrição.
            </p>
        </section>

        <section>
            <h3>Quem acessa</h3>
            <p>
                Analistas veem as denúncias atribuídas a eles. Administradores veem todas.
                Auditores veem só denúncias encerradas, sem a identidade de quem denunciou.
            </p>
        </section>
    </main>
</body>
</html>
