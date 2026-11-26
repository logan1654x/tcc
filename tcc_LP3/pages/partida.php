<?php
require_once __DIR__ . '/../includes/auth.php';
?>
<script>
    const usuarioId = <?= (int)$_SESSION['usuario_id'] ?>;
</script>

<!DOCTYPE html>
<html lang="en">
<audio id="bgMusic" loop autoplay>
    <source src="../assets/musicas_boss/Showtime_Imp.mp3" type="audio/mpeg">
</audio>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partida RPG</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../bosses/bosseshab.js"></script>
</head>
<body class="partida_pag">

<div id="turno_container">Vez do jogador</div>

<div id="ataque_boss_container">
    <div id="ataque_boss_caixa">
        <button id="fechar_ataque">X</button>
        <h2 id="nome_ataque"></h2>
        <p id="resultado_ataque"></p>
    </div>
</div>

<div id="quiz_container">
    <div id="quiz_conteudo">
        <h3>Quiz ambiental</h3>
        <p id="quiz_pergunta"></p>
        <div id="quiz_opcoes"></div>
        <p id="quiz_feedback"></p>
    </div>
</div>

<div id="info"></div>
<div id="boss_container"></div>

<div id="habilidades-container">
    <ul id="habilidades-list"></ul>
</div>

<script>
    // ===================== VARIÁVEIS GLOBAIS =====================
    let jogadorSelecionado = -1;
    let modoSelecaoAlvo = false;
    let curaPendente = null;
    let ataqueSelecionado = false;
    let danoAtaque = 0;

    // ===================== BATALHA =====================
    let batalha = {
        turno: "jogador",
        bossControlado: false,
        bonusAtaque: 0,
        bonusCura: 0,
        reducaoAtaqueBoss: 0,

        jogadores: [
            { id: 1, nome: "", vida: 100, vidaMax: 100 },
            { id: 2, nome: "", vida: 100, vidaMax: 100 },
            { id: 3, nome: "", vida: 100, vidaMax: 100 }
        ],
        boss: {
            id: "boss",
            nome: "Boss",
            vida: 0,
            vidaMax: 0
        },
        jaAgui: [false, false, false]
    };

    // ===================== FUNÇÕES AUXILIARES =====================
    function criarBarraVida(atual, max, tipo) {
        let pct = (atual / max) * 100;
        return `
            <div class="vida_texto">Vida: ${atual}/${max}</div>
            <div class="barra">
                <div class="vida ${tipo}" style="width:${pct}%"></div>
            </div>
        `;
    }

    function atualizarVidaJogadores() {
        const personagens = document.querySelectorAll(".personagem");
        batalha.jogadores.forEach((jogador, index) => {
            let personagem = personagens[index];
            if (!personagem) return;
            let barra = personagem.querySelector(".vida.player");
            let texto = personagem.querySelector(".vida_texto");
            let pct = (jogador.vida / jogador.vidaMax) * 100;
            if (pct < 0) pct = 0;
            barra.style.width = pct + "%";
            texto.textContent = `Vida: ${jogador.vida}/${jogador.vidaMax}`;
            if (jogador.vida <= 0) {
                personagem.style.opacity = "0.3";
                personagem.style.pointerEvents = "none";
                personagem.classList.add("morto");
                batalha.jaAgui[index] = true;
            }
        });
        personagens.forEach((div, i) => {
            if (batalha.jaAgui[i] && batalha.jogadores[i].vida > 0) {
                div.style.opacity = "0.6";
                div.style.border = "2px solid #888";
            } else if (batalha.jogadores[i].vida > 0) {
                div.style.opacity = "1";
                div.style.border = "";
            }
        });
    }

    function atualizarVidaBoss() {
        const barraVida = document.querySelector(".vida.boss");
        const textoVida = document.querySelector(".boss_vida .vida_texto");
        if (!barraVida || !textoVida) return;
        if (batalha.boss.vida > 0) {
            let pct = (batalha.boss.vida / batalha.boss.vidaMax) * 100;
            barraVida.style.width = pct + "%";
            textoVida.textContent = `Vida: ${batalha.boss.vida}/${batalha.boss.vidaMax}`;
        } else {
            barraVida.style.width = "0%";
            textoVida.textContent = `Vida: 0/${batalha.boss.vidaMax}`;
            mostrar_resultado("VITÓRIA", "O boss foi derrotado!");
            setTimeout(() => window.location.href = "../pages/index.php", 3000);
        }
    }

    function atualizar_contai() {
        const caixa = document.getElementById("turno_container");
        if (batalha.turno === "jogador") {
            let agiram = batalha.jaAgui.filter(a => a === true).length;
            caixa.innerText = `Vez do jogador (${agiram}/3 agiram)`;
        } else {
            caixa.innerText = "Vez do boss";
        }
    }

    function turnoboss() {
        batalha.turno = "boss";
        batalha.jaAgui = [false, false, false];
        atualizar_contai();
        ataque_do_boss();
    }

    function ataque_do_boss() {
        if(batalha.bossControlado){
            alert("O boss está sob controle e perdeu o turno!");
            batalha.bossControlado = false;
            batalha.turno = "jogador";
            batalha.jaAgui = [false, false, false];
            atualizarVidaJogadores();
            atualizar_contai();
            resetarSelecao();
            return;
        }

       let partida = JSON.parse(
    localStorage.getItem("partida_" + usuarioId)
);
        if (!partida) {
            alert("Partida não encontrada!");
            return;
        }
        let bossAtual;
        if (partida.local == "deserto") bossAtual = bosses.deserto;
        else if (partida.local == "floresta") bossAtual = bosses.floresta;
        else bossAtual = bosses.montanha;

        let habilidade = bossAtual.habilidades[Math.floor(Math.random() * bossAtual.habilidades.length)];
        let resultado = "";

        if (habilidade.tipo == "ataque_area") {
            batalha.jogadores.forEach(jogador => {
                let danoFinal = habilidade.dano - batalha.reducaoAtaqueBoss;
                if(danoFinal < 0) danoFinal = 0;
                jogador.vida -= danoFinal;
                resultado += `${jogador.nome} perdeu ${danoFinal} de vida<br>`;
            });
        } else if (habilidade.tipo == "ataque") {
            let alvo = Math.floor(Math.random() * 3);
            let danoFinal = habilidade.dano - batalha.reducaoAtaqueBoss;
            if(danoFinal < 0) danoFinal = 0;
            batalha.jogadores[alvo].vida -= danoFinal;
            resultado += `${batalha.jogadores[alvo].nome} perdeu ${danoFinal} de vida`;
        }

        mostrar_ataque_boss(habilidade.nome, resultado);
        atualizarVidaJogadores();
        verificarDerrota();

        // Volta o turno para o jogador
        batalha.turno = "jogador";
        batalha.jaAgui = [false, false, false];
        atualizar_contai();
        resetarSelecao();
    }

    // Função auxiliar para resetar seleção de personagem e modo de cura
    function resetarSelecao() {
        jogadorSelecionado = -1;
        modoSelecaoAlvo = false;
        curaPendente = null;
        document.querySelectorAll('.personagem').forEach(el => {
            el.style.border = '';
            el.style.opacity = '1';
            el.style.cursor = 'pointer';
            el.style.boxShadow = '';
        });
        document.getElementById('habilidades-list').innerHTML = '';
    }

    function mostrar_ataque_boss(nome, resultado) {
        document.getElementById("nome_ataque").innerText = "Boss usou: " + nome;
        document.getElementById("resultado_ataque").innerHTML = resultado;
        document.getElementById("ataque_boss_container").style.display = "block";
    }

    function verificarDerrota() {
        let mortos = batalha.jogadores.filter(j => j.vida <= 0);
        if (mortos.length == 3) {
            mostrar_resultado("DERROTA", "Todos os jogadores foram derrotados!");
            setTimeout(() => window.location.href = "../pages/index.php", 3000);
        }
    }

    function mostrar_resultado(titulo, texto) {
        document.getElementById("nome_ataque").innerText = titulo;
        document.getElementById("resultado_ataque").innerHTML = texto;
        document.getElementById("ataque_boss_container").style.display = "block";
    }

    // ===================== FUNÇÕES DE CURA E SELEÇÃO DE ALVO =====================
    function iniciarSelecaoAlvo(nomeHabilidade, quantidadeCura) {
        modoSelecaoAlvo = true;
        curaPendente = { nome: nomeHabilidade, cura: quantidadeCura };

        const container = document.getElementById('habilidades-list');
        container.innerHTML = `
            <li style="background:#2b7a3e;color:white;text-align:center;padding:10px;list-style:none;border-radius:8px;">
                ${nomeHabilidade} - Clique em um personagem para curar
            </li>
            <li style="text-align:center;color:#e8e507;padding:5px;list-style:none;">
                Clique em qualquer membro da equipe (vivo)
            </li>
            <li style="text-align:center;color:#ff6b6b;padding:5px;cursor:pointer;list-style:none;" onclick="cancelarSelecao()">
                Cancelar
            </li>
        `;

        const divs = document.querySelectorAll('.personagem');
        divs.forEach((div, i) => {
            const jogador = batalha.jogadores[i];
            if (jogador && jogador.vida > 0) {
                div.style.border = '3px solid #e8e507';
                div.style.cursor = 'pointer';
                div.style.boxShadow = '0 0 15px rgba(232,229,7,0.3)';
                div.dataset.alvo = 'true';
            } else {
                div.style.opacity = '0.4';
                div.style.cursor = 'not-allowed';
                div.dataset.alvo = 'false';
            }
        });
    }

    function cancelarSelecao() {
        modoSelecaoAlvo = false;
        curaPendente = null;
        const divs = document.querySelectorAll('.personagem');
        divs.forEach(div => {
            div.style.border = '';
            div.style.cursor = 'pointer';
            div.style.boxShadow = '';
            div.style.opacity = '1';
            div.dataset.alvo = 'false';
        });
        document.getElementById('habilidades-list').innerHTML = '';
    }

    function aplicarBuff(nome){
        if (batalha.turno !== "jogador") return;
        if (jogadorSelecionado === -1) { alert("Selecione um personagem!"); return; }
        if (batalha.jaAgui[jogadorSelecionado]) { alert("Este personagem já agiu!"); return; }

        batalha.bonusAtaque += 10;
        if (batalha.bonusAtaque > 50) batalha.bonusAtaque = 50;

        batalha.jaAgui[jogadorSelecionado] = true;
        atualizarVidaJogadores();
        atualizar_contai();

        alert(nome + " aumentou o ataque da equipe!");

        if(batalha.jaAgui.every(v => v === true)){
            setTimeout(() => turnoboss(), 500);
        }
    }

    function aplicarDebuff(nome){
        if (batalha.turno !== "jogador") return;
        if (jogadorSelecionado === -1) { alert("Selecione um personagem!"); return; }
        if (batalha.jaAgui[jogadorSelecionado]) { alert("Este personagem já agiu!"); return; }

        batalha.reducaoAtaqueBoss += 10;
        if (batalha.reducaoAtaqueBoss > 50) batalha.reducaoAtaqueBoss = 50;

        batalha.jaAgui[jogadorSelecionado] = true;
        atualizarVidaJogadores();
        atualizar_contai();

        alert(nome + " reduziu o ataque do boss!");

        if(batalha.jaAgui.every(v => v === true)){
            setTimeout(() => turnoboss(), 500);
        }
    }

    function aplicarControle(nome){
        if (batalha.turno !== "jogador") return;
        if (jogadorSelecionado === -1) { alert("Selecione um personagem!"); return; }
        if (batalha.jaAgui[jogadorSelecionado]) { alert("Este personagem já agiu!"); return; }

        let chance = Math.random();
        if(chance <= 0.5){
            batalha.bossControlado = true;
            alert(nome + " funcionou! O boss perdeu o próximo turno.");
        } else {
            alert(nome + " falhou! O boss resistiu ao controle.");
        }

        batalha.jaAgui[jogadorSelecionado] = true;
        atualizarVidaJogadores();
        atualizar_contai();

        if(batalha.jaAgui.every(v => v === true)){
            setTimeout(() => turnoboss(), 500);
        }
    }

    function aplicarCuraNoAlvo(index, quantidade) {
        const jogador = batalha.jogadores[index];
        if (!jogador || jogador.vida <= 0) {
            alert("Este personagem está morto!");
            return false;
        }
        const curaReal = Math.min(quantidade + batalha.bonusCura, jogador.vidaMax - jogador.vida);
        jogador.vida += curaReal;

        atualizarVidaJogadores();

        const divs = document.querySelectorAll('.personagem');
        if (divs[index]) {
            divs[index].style.border = '3px solid #a8e6cf';
            setTimeout(() => divs[index].style.border = '', 1000);
        }

        modoSelecaoAlvo = false;
        const nomeCura = curaPendente.nome;
        curaPendente = null;

        const divsAll = document.querySelectorAll('.personagem');
        divsAll.forEach(div => {
            div.style.border = '';
            div.style.cursor = 'pointer';
            div.style.boxShadow = '';
            div.style.opacity = '1';
            div.dataset.alvo = 'false';
        });

        const container = document.getElementById('habilidades-list');
        container.innerHTML = `
            <li style="background:#2b7a3e;color:#a8e6cf;text-align:center;padding:10px;list-style:none;border-radius:8px;">
                ${nomeCura} aplicada com sucesso em ${jogador.nome}!
            </li>
        `;
        setTimeout(() => container.innerHTML = '', 2000);

        if (jogadorSelecionado !== -1) {
            batalha.jaAgui[jogadorSelecionado] = true;
            atualizarVidaJogadores();
            atualizar_contai();
        }

        if (batalha.jaAgui.every(v => v === true)) {
            setTimeout(() => turnoboss(), 500);
        }
        return true;
    }

    // ===================== FUNÇÕES DE ATAQUE =====================
    function ativarAtaqueBoss(dano) {
        ataqueSelecionado = true;
        danoAtaque = dano;
        const boss = document.getElementById("boss_container");
        boss.classList.add("ataque_ativo");
        document.getElementById('habilidades-list').innerHTML = '<li style="text-align:center;color:#e8e507;font-weight:bold;list-style:none;">Clique no BOSS para atacar!</li>';
    }

    const perguntasAmbientais = [
{
        pergunta: "O que pode acontecer quando muitos peixes morrem em um rio?",
        opcoes: [
            "A água fica mais limpa",
            "Pode faltar oxigênio na água",
            "O rio fica mais profundo"
        ],
        correta: 1
    },
    {
        pergunta: "Por que não devemos jogar óleo de cozinha na pia?",
        opcoes: [
            "Porque pode poluir a água e entupir tubulações",
            "Porque ajuda os peixes a respirar",
            "Porque faz a água evaporar mais rápido"
        ],
        correta: 0
    },
    {
        pergunta: "O que as árvores ajudam a fazer nas cidades?",
        opcoes: [
            "Aumentar a poluição do ar",
            "Diminuir a sombra nas ruas",
            "Melhorar a qualidade do ar e refrescar o ambiente"
        ],
        correta: 2
    },
    {
        pergunta: "Por que é importante separar o lixo reciclável?",
        opcoes: [
            "Para facilitar o reaproveitamento de materiais",
            "Para produzir mais lixo",
            "Para impedir a coleta de lixo"
        ],
        correta: 0
    },
    {
        pergunta: "O que pode acontecer quando uma floresta é desmatada?",
        opcoes: [
            "Os animais sempre encontram mais alimento",
            "Muitos animais podem perder seu habitat",
            "A quantidade de árvores aumenta"
        ],
        correta: 1
    },
    {
        pergunta: "Qual atitude ajuda a economizar água?",
        opcoes: [
            "Deixar a torneira aberta ao escovar os dentes",
            "Lavar a calçada com mangueira todos os dias",
            "Fechar a torneira enquanto escova os dentes"
        ],
        correta: 2
    },
    {
        pergunta: "Por que devemos evitar o uso excessivo de plástico descartável?",
        opcoes: [
            "Porque pode poluir rios e mares",
            "Porque desaparece imediatamente na natureza",
            "Porque não afeta os animais"
        ],
        correta: 0
    },
    {
        pergunta: "O que é uma espécie ameaçada de extinção?",
        opcoes: [
            "Uma espécie que vive apenas em zoológicos",
            "Uma espécie que corre risco de desaparecer",
            "Uma espécie que se reproduz muito rápido"
        ],
        correta: 1
    },
    {
        pergunta: "Como a poluição do ar pode afetar as pessoas?",
        opcoes: [
            "Melhora a respiração",
            "Não causa nenhum efeito",
            "Pode causar problemas respiratórios"
        ],
        correta: 2
    },
    {
        pergunta: "Por que preservar as nascentes é importante?",
        opcoes: [
            "Porque elas ajudam a abastecer rios e outros cursos de água",
            "Porque impedem o crescimento das plantas",
            "Porque tornam a água imprópria para consumo"
        ],
        correta: 0
    }
];

let habilidadePendente = null;
let perguntaAtual = null;

function mostrarQuizAmbiental(habilidade) {
    habilidadePendente = habilidade;

    perguntaAtual = perguntasAmbientais[
        Math.floor(Math.random() * perguntasAmbientais.length)
    ];

    document.getElementById("quiz_pergunta").textContent =
        perguntaAtual.pergunta;

    const opcoes = document.getElementById("quiz_opcoes");
    const feedback = document.getElementById("quiz_feedback");

    opcoes.innerHTML = "";
    feedback.textContent = "";

    perguntaAtual.opcoes.forEach((opcao, indice) => {
        const botao = document.createElement("button");
        botao.textContent = opcao;
        botao.onclick = () => responderQuizAmbiental(indice);
        opcoes.appendChild(botao);
    });

    document.getElementById("quiz_container").style.display = "flex";
}

function responderQuizAmbiental(indiceEscolhido) {
    const feedback = document.getElementById("quiz_feedback");

    // Impede que o jogador clique em mais de uma resposta.
    document.querySelectorAll("#quiz_opcoes button").forEach(botao => {
        botao.disabled = true;
    });

    if (indiceEscolhido === perguntaAtual.correta) {
        feedback.textContent = "Correto! Habilidade liberada.";
        feedback.style.color = "green";

        setTimeout(() => {
            document.getElementById("quiz_container").style.display = "none";

            const habilidade = habilidadePendente;
            habilidadePendente = null;

            executarHabilidade(habilidade);
        }, 700);

    } else {
        feedback.textContent = "Resposta incorreta! Você perdeu sua ação.";
        feedback.style.color = "red";

        setTimeout(() => {
            document.getElementById("quiz_container").style.display = "none";


            batalha.jaAgui[jogadorSelecionado] = true;

            atualizarVidaJogadores();
            atualizar_contai();

            habilidadePendente = null;

            if (batalha.jaAgui.every(agiu => agiu === true)) {
                setTimeout(() => turnoboss(), 500);
            }
        }, 1000);
    }
}

function executarHabilidade(habilidade) {
    const { nome, tipo, dano, cura } = habilidade;

    if (tipo === "Cura" || tipo === "cura") {
        iniciarSelecaoAlvo(nome, cura);
        return;
    }

    if (tipo === "Ataque" || tipo === "ataque") {
        ativarAtaqueBoss(dano + batalha.bonusAtaque);
        return;
    }

    if (tipo === "Buff" || tipo === "buff") {
        aplicarBuff(nome);
        return;
    }

    if (tipo === "Debuff" || tipo === "debuff") {
        aplicarDebuff(nome);
        return;
    }

        if (tipo === "Passiva" || tipo === "passiva") {
        batalha.jaAgui[jogadorSelecionado] = true;

        atualizarVidaJogadores();
        atualizar_contai();

        if (batalha.jaAgui.every(agiu => agiu === true)) {
            setTimeout(() => turnoboss(), 500);
        }

        return;
    }

    if (tipo === "Controle" || tipo === "controle") {
        aplicarControle(nome);
    }
}

    // ===================== FUNÇÃO PRINCIPAL DE HABILIDADE =====================
    function ver_ação(nome, tipo, dano, cura) {
    if (batalha.turno !== "jogador") {
        alert("Aguarde o turno do boss!");
        return;
    }

    if (jogadorSelecionado === -1) {
        alert("Selecione um personagem primeiro!");
        return;
    }

    if (batalha.jaAgui[jogadorSelecionado]) {
        alert("Este personagem já agiu neste turno!");
        return;
    }

    if ((tipo === "Cura" || tipo === "cura") && (!cura || cura <= 0)) {
        alert("Esta habilidade não tem cura!");
        return;
    }

    if ((tipo === "Ataque" || tipo === "ataque") && batalha.boss.vida <= 0) {
        alert("O boss já foi derrotado!");
        return;
    }

    // Só depois de validar a habilidade, apresenta o quiz.
    mostrarQuizAmbiental({ nome, tipo, dano, cura });
}

    // ===================== INICIAR PARTIDA =====================
    async function iniciarPartida() {
      let partida = JSON.parse(
    localStorage.getItem("partida_" + usuarioId)
);

        
        if (!partida) {
            alert("Partida não encontrada!");
            return;
        }

        if (partida.dificuldade == "Fácil") {
            batalha.boss.vida = 600;
            batalha.boss.vidaMax = 600;
        } else if (partida.dificuldade == "Médio") {
            batalha.boss.vida = 800;
            batalha.boss.vidaMax = 800;
        } else {
            batalha.boss.vida = 1000;
            batalha.boss.vidaMax = 1000;
        }

        document.body.classList.add(partida.local);
        const bossContainer = document.getElementById("boss_container");

       let imgSrc = "";

if (partida.local === "mata_atlantica") {
    imgSrc = "../bosses/mata_atlantica/boss_mata_atlantica.png";
} 
else if (partida.local === "amazonia") {
    imgSrc = "../bosses/amazonia/boss_amazonia.png";
} 
else if (partida.local === "caatinga") {
    imgSrc = "../bosses/caatinga/boss_caatinga.png";
}

bossContainer.innerHTML = `
    <img src="${imgSrc}" alt="Boss">
    
    <div class="boss_vida">
        ${criarBarraVida(
            batalha.boss.vida,
            batalha.boss.vidaMax,
            "boss"
        )}
    </div>
`;

        try {
            const response = await fetch("partida_perso_pegar.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ personagens: partida.personagens })
            });
            if (!response.ok) throw new Error("Erro ao buscar personagens");

            const personagens = await response.json();
            const containerPersonagens = document.getElementById("info");
            const containerHabilidades = document.getElementById("habilidades-list");
            containerPersonagens.innerHTML = "";
            containerHabilidades.innerHTML = "";

            personagens.forEach((p, index) => {
                const jogador = batalha.jogadores[index];
 
                p.habilidades.forEach(h => {
                    if (h.tipo === "Passiva" || h.tipo === "passiva") {
                        batalha.bonusCura += 10;
                        if (batalha.bonusCura > 50) batalha.bonusCura = 50;
                    }
                });

                const div = document.createElement("div");
                div.className = "personagem";
                div.dataset.index = index;
                div.innerHTML = `
                    <img src="../${p.imagem}" alt="${p.nome}">
                    <strong>Jogador ${jogador.id} - ${p.nome}</strong>
                    ${criarBarraVida(jogador.vida, jogador.vidaMax, "player")}
                    <div style="font-size:0.7rem;color:#888;margin-top:4px;">${batalha.jaAgui[index] ? '✅ Agiu' : '⏳ Aguardando'}</div>
                `;

                div.addEventListener("click", function(e) {
                    e.stopPropagation();
                    const idx = parseInt(this.dataset.index);

                    if (modoSelecaoAlvo) {
                        aplicarCuraNoAlvo(idx, curaPendente.cura);
                        return;
                    }

                    if (batalha.jaAgui[idx] || batalha.jogadores[idx].vida <= 0) {
                        alert("Este personagem não pode agir agora.");
                        return;
                    }

                    jogadorSelecionado = idx;
                    document.querySelectorAll('.personagem').forEach(el => el.style.border = '');
                    this.style.border = '3px solid #e8e507';

                    containerHabilidades.innerHTML = "";
                    const header = document.createElement("li");
                    header.style.background = "#2b7a3e";
                    header.style.color = "white";
                    header.style.textAlign = "center";
                    header.style.fontWeight = "bold";
                    header.style.padding = "10px";
                    header.style.listStyle = "none";
                    header.style.borderRadius = "8px";
                    header.textContent = `${p.nome} - Selecione uma habilidade`;
                    containerHabilidades.appendChild(header);

                    p.habilidades.forEach(h => {
                        const li = document.createElement("li");
                        let icone = "";
                        let cor = "#ffffff";
                        if (h.tipo === "Cura" || h.tipo === "cura") {
                            icone = "[CURA] ";
                            cor = "#a8e6cf";
                        } else if (h.tipo === "Ataque" || h.tipo === "ataque") {
                            icone = "[ATAQUE] ";
                            cor = "#ff6b6b";
                        } else if (h.tipo === "Buff" || h.tipo === "buff") {
                            icone = "[BUFF] ";
                            cor = "#ffd93d";
                        } else if (h.tipo === "Debuff" || h.tipo === "debuff") {
                            icone = "[DEBUFF] ";
                            cor = "#b388ff";
                        } else if (h.tipo === "Controle" || h.tipo === "controle") {
                            icone = "[CONTROLE] ";
                            cor = "#4fc3f7";
                        } else if (h.tipo === "Passiva" || h.tipo === "passiva") {
                            icone = "[PASSIVA] ";
                            cor = "#ff9800";
                        }

                        let texto = icone + h.nome;
                        if (h.dano > 0) texto += ` - Dano: ${h.dano}`;
                        if (h.cura > 0) texto += ` - Cura: ${h.cura}`;

                        li.textContent = texto;
                        li.style.color = cor;
                        li.style.cursor = "pointer";
                        li.style.padding = "8px 12px";
                        li.style.margin = "4px 0";
                        li.style.border = "1px solid #333";
                        li.style.borderRadius = "4px";
                        li.style.listStyle = "none";

                        li.addEventListener("mouseenter", function() {
                            this.style.background = "rgba(255,255,255,0.1)";
                        });
                        li.addEventListener("mouseleave", function() {
                            this.style.background = "transparent";
                        });

                        li.addEventListener("click", function(e) {
                            e.stopPropagation();
                            ver_ação(h.nome, h.tipo, h.dano, h.cura);
                        });
                        containerHabilidades.appendChild(li);
                    });
                });

                containerPersonagens.appendChild(div);
            });

            batalha.jaAgui = [false, false, false];
            atualizar_contai();
            atualizarVidaJogadores();
        } catch (err) {
            console.error(err);
            document.getElementById("info").innerHTML = "Erro ao carregar personagens.";
        }
    }

    iniciarPartida();

    // ===================== EVENTOS DO BOSS =====================
    const bossContainer = document.getElementById("boss_container");

    bossContainer.addEventListener("click", function(e) {
        e.stopPropagation();
        if (ataqueSelecionado && batalha.turno === "jogador") {
            batalha.boss.vida -= danoAtaque;
            atualizarVidaBoss();

            batalha.jaAgui[jogadorSelecionado] = true;
            atualizarVidaJogadores();
            atualizar_contai();

            if (batalha.boss.vida <= 0) return;

            ataqueSelecionado = false;
            danoAtaque = 0;
            this.classList.remove("ataque_ativo");

            if (batalha.jaAgui.every(v => v === true)) {
                setTimeout(() => turnoboss(), 500);
            } else {
                document.getElementById('habilidades-list').innerHTML = '';
                jogadorSelecionado = -1;
                document.querySelectorAll('.personagem').forEach(el => el.style.border = '');
                const container = document.getElementById('habilidades-list');
                container.innerHTML = `
                    <li style="background:#2b7a3e;color:#e8e507;text-align:center;padding:10px;list-style:none;border-radius:8px;">
                        Escolha o próximo personagem para agir
                    </li>
                `;
            }
        }
    });

    document.addEventListener("click", function(e) {
        if (!ataqueSelecionado) return;
        if (!e.target.closest("#boss_container")) {
            ataqueSelecionado = false;
            danoAtaque = 0;
            bossContainer.classList.remove("ataque_ativo");
            document.getElementById('habilidades-list').innerHTML = '';
        }
    });

    document.getElementById("fechar_ataque").addEventListener("click", function() {
        document.getElementById("ataque_boss_container").style.display = "none";
        batalha.turno = "jogador";
        atualizar_contai();
    });
</script>
</body>
</html>