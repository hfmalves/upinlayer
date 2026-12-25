<?php

return [
    'products' => [
        'title' => 'Artigos e variantes',
        'intro' => 'O artigo é o modelo. As variantes são os tamanhos e as cores dele.',
        'steps' => [
            'Em [[Catalog.products]] carregue em [[Catalog.create]] e preencha pelo menos o SKU, o nome e o estado.',
            'Escolha a categoria: ela traz os atributos que o artigo deve ter.',
            'Abra o artigo e junte as [[Catalog.variants]], com o GTIN ou o RFID de cada uma.',
            'Junte fotos e escolha a principal com [[Catalog.make_main]].',
            'Preencha o preço de custo e o de venda. Uma variante sem preço usa o do artigo.',
        ],
        'tips' => [
            'Tem muitos artigos? Traga-os de uma vez pelos canais.',
        ],
    ],
    'organise' => [
        'title' => 'Categorias, atributos e estados',
        'intro' => 'A plataforma não traz listas feitas: cria as que a sua empresa usa.',
        'steps' => [
            'Em [[Catalog.categories]] crie os níveis, por exemplo Mulher › Calças › Jeans, com [[Catalog.parent_id]].',
            'Em [[Catalog.attributes]] crie a cor, o tamanho ou o que precisar. Num atributo do tipo lista, abra-o e junte as opções.',
            'Para atributos que só servem alguns artigos, use [[Catalog.groups]] e ligue o grupo à categoria.',
            'Em [[Catalog.statuses]] crie os passos do artigo: protótipo, compras, vendas.',
        ],
        'tips' => [
            'Em cada estado diga se o artigo sai nas exportações. O nome é livre; é esta escolha que conta.',
        ],
    ],
    'translations' => [
        'title' => 'Idiomas dos artigos',
        'intro' => 'Os nomes e as descrições podem ter até seis idiomas.',
        'steps' => [
            'Em [[Catalog.languages]] junte os idiomas em que vende e marque o principal.',
            'Ao editar um artigo, uma categoria ou uma opção, escreva cada idioma na sua bandeira, em [[Catalog.translations]].',
            'Onde não escrever, é usado o texto principal, que aparece a cinzento.',
        ],
        'tips' => [
            'Mudar o idioma principal não traduz o que já está escrito.',
        ],
    ],
    'partners' => [
        'title' => 'Fornecedores, operadores e instalações',
        'intro' => 'Quem fornece, quem responde pelo produto e onde é feito.',
        'steps' => [
            'Em [[Catalog.suppliers]] junte cada fornecedor, com o email para onde vão os pedidos.',
            'Em [[Catalog.operators]] registe o fabricante, o importador e outros responsáveis.',
            'Em [[Catalog.facilities]] registe as fábricas e os armazéns.',
            'Abra um artigo e ligue os operadores em [[Catalog.product_operators]].',
        ],
        'tips' => [
            'O fabricante ou o importador costuma ser pedido no passaporte.',
        ],
    ],
];
