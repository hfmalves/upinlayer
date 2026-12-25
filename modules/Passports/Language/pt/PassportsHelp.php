<?php

return [
    'rules' => [
        'title' => 'Regras do passaporte',
        'intro' => 'Que dados são precisos e quem os pode ver.',
        'steps' => [
            'Em [[Passports.schemas]] crie uma regra para todos os artigos ou para uma categoria.',
            'Junte os campos. Para cada um escolha a importância, se exige prova e quem o vê.',
            'Carregue em [[Passports.activate]].',
            'Em [[Passports.readiness]] veja o que falta em cada artigo e peça-o ao fornecedor.',
        ],
        'tips' => [
            'Uma regra usada não se altera: carregue em [[Passports.new_version]].',
            'A plataforma ajuda a preparar os dados. Confirme com a lei o que é obrigatório para si.',
        ],
    ],
    'publish' => [
        'title' => 'Publicar um passaporte',
        'intro' => 'A página pública que se abre com o código QR.',
        'steps' => [
            'Em [[Passports.passports]] carregue em [[Catalog.create]] e escolha o artigo, o lote ou uma só peça.',
            'Abra-o e carregue em [[Passports.submit_review]].',
            'Quem aprova carrega em [[Passports.do_approve]] e depois em [[Passports.do_publish]].',
            'Se os dados mudarem, carregue em [[Passports.submit_version]]. O código QR é sempre o mesmo.',
        ],
        'tips' => [
            'Com dados obrigatórios em falta não é possível publicar.',
            'O envio ao registo europeu é, por agora, uma simulação.',
        ],
    ],
    'labels' => [
        'title' => 'Imprimir etiquetas com QR',
        'intro' => 'Muitas etiquetas de uma vez, em rolo ou em folha.',
        'steps' => [
            'Em [[Passports.print_labels]] marque os passaportes, ou escolha todos os da pesquisa.',
            'Escolha o formato e as cópias. Numa folha já começada, preencha [[Passports.skip]].',
            'Carregue em [[Passports.see_labels]] e depois em [[Passports.print]].',
            'Para outras medidas, crie um formato em [[Passports.labels]].',
        ],
        'tips' => [
            'Na impressora use escala 100% e sem margens. Imprima uma e leia-a com o telemóvel antes de imprimir todas.',
        ],
    ],
];
