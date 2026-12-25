<?php

return [
    'import' => [
        'title' => 'Importar de Excel, XML ou API',
        'intro' => 'Um canal guarda como cada fornecedor ou loja escreve os artigos.',
        'steps' => [
            'Em [[Channels.channels]] carregue em [[Catalog.create]] e escolha o sentido e a ligação.',
            'Abra o canal e, em [[Channels.fields]], diga como ele chama a cada campo seu. Comece pelo SKU.',
            'Junte o ficheiro, ou só carregue em [[Channels.import_now]] numa API.',
            'Se aparecerem nomes por ligar, carregue em [[Channels.solve]]: por exemplo, o "amarelo" do fornecedor é o seu "verde torrado".',
            'Veja o resultado em [[Channels.history]] e o que falhou em [[Channels.see_errors]].',
            'Para repetir sem ninguém carregar, preencha [[Channels.schedule]].',
        ],
        'tips' => [
            'Os artigos novos entram como rascunho. O que não vier no ficheiro fica como está.',
        ],
    ],
    'erp' => [
        'title' => 'Ligar o ERP (SQL Server)',
        'intro' => 'Lê os artigos diretamente da base de dados do seu programa.',
        'steps' => [
            'Crie um canal com a ligação [[Channels.connection_mssql]] e escolha o programa. Se não estiver na lista, use [[Channels.erp_other]].',
            'Escreva o servidor, a base de dados e um utilizador que só possa ler.',
            'Abra o canal e carregue em [[Channels.db_open]].',
            'Escolha a vista, confirme as primeiras linhas e carregue em [[Channels.use_suggested]].',
            'Reveja os campos e importe.',
        ],
        'tips' => [
            'Os campos sugeridos são um ponto de partida: confirme cada um antes de importar tudo.',
            'A plataforma só lê. Nunca escreve no seu ERP.',
        ],
    ],
    'export' => [
        'title' => 'Enviar para lojas, com preços próprios',
        'intro' => 'Cada loja recebe os nomes, o idioma e o preço dela.',
        'steps' => [
            'Crie um canal com o sentido [[Channels.direction_export]] e escolha o idioma.',
            'Em [[Channels.fields]] escolha o que a loja recebe.',
            'Em [[Channels.prices]] escreva o preço nesta loja. Sem preço, segue o normal.',
            'Carregue em [[Channels.download]] ou, numa API, em [[Channels.export_now]].',
        ],
        'tips' => [
            'Só saem os artigos cujo estado diz que estão disponíveis.',
        ],
    ],
];
