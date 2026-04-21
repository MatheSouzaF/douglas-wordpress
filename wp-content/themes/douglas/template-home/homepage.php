<?php
//Template Name: home

wp_enqueue_style('home', get_template_directory_uri() . '/assets/dist/css/home/home.css', ['main'], ASSETS_VERSION);
get_header();
?>

<!-- ======================================
       NAV
  ======================================= -->


<!-- ======================================
       HERO
  ======================================= -->
<?php
$hero_eyebrow = get_field('hero_eyebrow') ?: 'Douglas Silveira Advocacia';
$hero_title = get_field('hero_title') ?: "Seus direitos\nmerecem uma\ndefesa à altura.";
$hero_subtitle = get_field('hero_subtitle') ?: 'Especialistas em Direito do Trabalho e Previdenciário. Atuamos para que trabalhadores e segurados recebam o que é seu por direito — sem burocracia, sem jargão, com resultados.';
$hero_cta_primary_label = get_field('hero_cta_primary_label') ?: 'Falar com Advogado';
$hero_cta_primary_url = get_field('hero_cta_primary_url') ?: 'https://wa.me/5548999999999';
$hero_cta_secondary_label = get_field('hero_cta_secondary_label') ?: 'Conhecer o escritório';
$hero_cta_secondary_url = get_field('hero_cta_secondary_url') ?: '#areas';
$hero_image = get_field('hero_image') ?: get_template_directory_uri() . '/assets/dist/img/img-02.webp';
$hero_image_mobile = get_field('hero_image_mobile') ?: $hero_image;

$hero_title_lines = array_map('esc_html', explode("\n", $hero_title));
$hero_title_last = array_pop($hero_title_lines);
?>
<section id="hero">
 <div class="hero-bg"></div>
 <div class="hero-rule"></div>
 <div class="hero-img-wrap">
  <img src="<?php echo esc_url($hero_image); ?>" alt="" class="hero-img hero-img--desktop" />
  <img src="<?php echo esc_url($hero_image_mobile); ?>" alt="" class="hero-img hero-img--mobile" />
 </div>

 <div class="container">
  <div class="hero-content">
   <div class="hero-eyebrow">
    <span class="tag"><?php echo esc_html($hero_eyebrow); ?></span>
   </div>

   <h1 class="hero-title">
    <?php if ($hero_title_lines): ?>
     <?php echo implode('<br />', $hero_title_lines); ?><br /><em><?php echo $hero_title_last; ?></em>
    <?php else: ?>
     <em><?php echo $hero_title_last; ?></em>
    <?php endif; ?>
   </h1>

   <p class="hero-sub"><?php echo esc_html($hero_subtitle); ?></p>

   <div class="hero-actions">
    <a href="<?php echo esc_url($hero_cta_primary_url); ?>" class="btn-primary">
     <svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
      <path
       d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
     </svg>
     <?php echo esc_html($hero_cta_primary_label); ?>
    </a>
    <a href="<?php echo esc_url($hero_cta_secondary_url); ?>"
     class="btn-ghost"><?php echo esc_html($hero_cta_secondary_label); ?></a>
   </div>
  </div>
 </div>

 <div class="hero-scroll">
  <div class="scroll-line"></div>
  <span>scroll</span>
 </div>
</section>

<!-- ======================================
       CREDENCIAIS
  ======================================= -->
<section id="credenciais">
 <div class="container">
  <div class="credenciais-grid">
   <?php
   $cred_defaults = [
    ['numero' => 10, 'sufixo' => '+', 'label' => 'Anos de experiência'],
    ['numero' => 500, 'sufixo' => '+', 'label' => 'Casos encerrados'],
    ['numero' => 98, 'sufixo' => '%', 'label' => 'Taxa de sucesso'],
    ['numero' => 800, 'sufixo' => '+', 'label' => 'Clientes atendidos'],
   ];
   $cred_items = have_rows('credenciais_items') ? get_field('credenciais_items') : $cred_defaults;
   foreach ($cred_items as $item):
    $numero = isset($item['numero']) ? intval($item['numero']) : 0;
    $sufixo = isset($item['sufixo']) ? esc_html($item['sufixo']) : '+';
    $label = isset($item['label']) ? esc_html($item['label']) : '';
    ?>
    <div class="credencial-item reveal">
     <div class="credencial-number">
      <span class="cnt" data-target="<?php echo $numero; ?>">0</span><span><?php echo $sufixo; ?></span>
     </div>
     <div class="credencial-label"><?php echo $label; ?></div>
    </div>
   <?php endforeach; ?>
  </div>
 </div>
</section>

<!-- ======================================
       SOBRE
  ======================================= -->
<section id="sobre">
 <div class="container">
  <div class="sobre-grid">
   <div class="sobre-visual reveal-left">
    <div class="sobre-img-wrap">
     <?php
     $image = get_field('sobre_imagem');
     if ($image):
      $image_url = $image['url'];
      $image_alt = $image['alt']; ?>
      <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($image_alt); ?>" alt="Dr. Douglas Silveira"
       style="
                  width: 100%;
                  height: 100%;
                  object-fit: cover;
                  object-position: center top;
                ">
     <?php endif; ?>

    </div>
    <div class="sobre-accent-line"></div>
   </div>

   <div class="sobre-text">
    <span class="tag reveal"><?php echo get_field('sobre_tag'); ?></span>
    <h2 class="sobre-heading reveal">
     <?php echo get_field('sobre_titulo'); ?>
    </h2>
    <div class="sobre-body reveal">
     <?php echo get_field('sobre_descricao'); ?>
    </div>
    <div class="sobre-oab reveal">
     <?php echo get_field('sobre_numero_oab'); ?>
    </div>
   </div>
  </div>
 </div>
</section>

<!-- ======================================
       ÁREAS DE ATUAÇÃO
  ======================================= -->
<section id="areas">
 <div class="container">
  <div class="areas-header">
   <span class="tag reveal"><?php echo get_field('areas_tag'); ?></span>
   <h2 class="areas-title reveal">
    <?php echo get_field('areas_titulo'); ?>
   </h2>
  </div>

  <div class="areas-grid">
   <?php
   if (have_rows('areas_card')):
    while (have_rows('areas_card')):
     the_row(); ?>
     <div class="area-card reveal">
      <div class="area-number"><?php echo str_pad(get_row_index(), 2, '0', STR_PAD_LEFT); ?></div>
      <h3 class="area-title"><?php echo get_sub_field('areas_card_titulo'); ?></h3>
      <p class="area-desc">
       <?php echo get_sub_field('areas_card_descricao'); ?>
      </p>
      <div class="area-topics">
       <?php
       if (have_rows('areas_card_tag_repetidor')):
        while (have_rows('areas_card_tag_repetidor')):
         the_row(); ?>
         <span class="area-tag"><?php echo get_sub_field('areas_card_tag'); ?></span>

        <?php endwhile;
       endif; ?>

      </div>
     </div>
    <?php endwhile;
   endif; ?>
  </div>
 </div>
</section>

<!-- ======================================
       PROCESSO
  ======================================= -->
<?php
$processo_tag = get_field('processo_tag') ?: 'Como trabalhamos';
$processo_titulo = get_field('processo_titulo') ?: "Do primeiro contato\nà vitória final.";
$processo_descricao = get_field('processo_descricao') ?: 'Transparência em cada etapa. Você sempre saberá o que está acontecendo com o seu processo — sem surpresas, sem burocracia desnecessária.';

$processo_titulo_lines = array_map('esc_html', explode("\n", $processo_titulo));
$processo_titulo_last = array_pop($processo_titulo_lines);

$processo_etapas_defaults = [
 ['titulo' => 'Consulta inicial', 'descricao' => 'Ouvimos o seu caso com atenção. Analisamos os fatos, documentos e identificamos os seus direitos — sem julgamento, sem pressa.'],
 ['titulo' => 'Estratégia jurídica', 'descricao' => 'Definimos juntos o melhor caminho: negociação direta, recurso administrativo ou ação judicial — sempre com clareza sobre riscos e expectativas.'],
 ['titulo' => 'Acompanhamento ativo', 'descricao' => 'Monitoramos cada movimentação do processo e mantemos você informado em tempo real. Você nunca fica no escuro.'],
 ['titulo' => 'Resultado garantido', 'descricao' => 'Lutamos até o trânsito em julgado — e na execução, para que você receba cada centavo que lhe é devido.'],
];
$processo_etapas = have_rows('processo_etapas') ? get_field('processo_etapas') : $processo_etapas_defaults;
?>
<section id="processo">
 <div class="container">
  <div class="processo-header">
   <div>
    <span class="tag reveal"><?php echo esc_html($processo_tag); ?></span>
    <h2 class="processo-title reveal">
     <?php if ($processo_titulo_lines): ?>
      <?php echo implode('<br />', $processo_titulo_lines); ?><br /><em><?php echo $processo_titulo_last; ?></em>
     <?php else: ?>
      <em><?php echo $processo_titulo_last; ?></em>
     <?php endif; ?>
    </h2>
   </div>
   <p class="processo-desc reveal"><?php echo esc_html($processo_descricao); ?></p>
  </div>

  <div class="processo-timeline">
   <?php foreach ($processo_etapas as $i => $etapa): ?>
    <div class="step reveal">
     <div class="step-label">
      <p class="step-phase">Etapa <?php echo $i + 1; ?></p>
      <h3 class="step-title"><?php echo esc_html($etapa['titulo']); ?></h3>
     </div>
     <div class="step-body">
      <p class="step-desc"><?php echo esc_html($etapa['descricao']); ?></p>
     </div>
    </div>
   <?php endforeach; ?>
  </div>
 </div>
</section>

<!-- ======================================
       DEPOIMENTOS
  ======================================= -->
<?php
$dep_tag = get_field('depoimentos_tag') ?: 'Depoimentos';
$dep_titulo = get_field('depoimentos_titulo') ?: "O que dizem\nnossos clientes.";

$dep_titulo_lines = array_map('esc_html', explode("\n", $dep_titulo));
$dep_titulo_last = array_pop($dep_titulo_lines);

$dep_defaults = [
 ['texto' => '"Fui demitido sem justa causa e não sabia que tinha direito a muito mais do que me pagaram. O Dr. Douglas identificou irregularidades e conseguiu uma indenização que fez toda a diferença para minha família."', 'autor' => 'Carlos Eduardo M.', 'cargo' => 'Ex-funcionário — setor industrial'],
 ['texto' => '"Meu benefício do INSS foi negado três vezes antes de eu procurar o escritório. Em poucos meses, conseguimos não só o auxílio como os atrasados. Recomendo com toda certeza."', 'autor' => 'Aparecida F. S.', 'cargo' => 'Beneficiária INSS — aposentadoria por invalidez'],
 ['texto' => '"Profissionalismo e clareza do início ao fim. Sempre soube o que estava acontecendo no processo. O resultado foi além do que eu esperava. Um escritório que realmente cuida do cliente."', 'autor' => 'Ricardo A. T.', 'cargo' => 'Trabalhador — horas extras não pagas'],
];
$dep_items = have_rows('depoimentos_items') ? get_field('depoimentos_items') : $dep_defaults;
?>
<section id="depoimentos">
 <div class="container">
  <div class="depoimentos-header">
   <div>
    <span class="tag reveal"><?php echo esc_html($dep_tag); ?></span>
    <h2 class="depoimentos-title reveal">
     <?php if ($dep_titulo_lines): ?>
      <?php echo implode('<br />', $dep_titulo_lines); ?><br /><em><?php echo $dep_titulo_last; ?></em>
     <?php else: ?>
      <em><?php echo $dep_titulo_last; ?></em>
     <?php endif; ?>
    </h2>
   </div>
  </div>

  <div class="depoimentos-grid">
   <?php foreach ($dep_items as $dep):
    $dep_texto = isset($dep['texto']) ? esc_html($dep['texto']) : '';
    $dep_autor = isset($dep['autor']) ? esc_html($dep['autor']) : '';
    $dep_cargo = isset($dep['cargo']) ? esc_html($dep['cargo']) : '';
    ?>
    <div class="depoimento-card reveal">
     <div class="depoimento-stars">
      <div class="star"></div>
      <div class="star"></div>
      <div class="star"></div>
      <div class="star"></div>
      <div class="star"></div>
     </div>
     <p class="depoimento-text"><?php echo $dep_texto; ?></p>
     <div class="depoimento-author"><?php echo $dep_autor; ?></div>
     <div class="depoimento-role"><?php echo $dep_cargo; ?></div>
    </div>
   <?php endforeach; ?>
  </div>
 </div>
</section>

<!-- ======================================
       FAQ
  ======================================= -->
<?php
$faq_tag   = get_field('faq_tag')   ?: 'Dúvidas frequentes';
$faq_titulo = get_field('faq_titulo') ?: "Perguntas que\ntodo cliente faz.";
$faq_sub   = get_field('faq_sub')   ?: 'Não encontrou sua dúvida? Entre em contato — respondemos pelo WhatsApp.';

$faq_titulo_lines = array_map('esc_html', explode("\n", $faq_titulo));
$faq_titulo_last  = array_pop($faq_titulo_lines);

$faq_defaults = [
 ['pergunta' => 'Preciso pagar para a primeira consulta?', 'resposta' => 'A primeira consulta é realizada para avaliarmos o seu caso. Entre em contato para confirmar as condições — em muitas situações trabalhistas, o advogado atua em regime de êxito (honorários só em caso de vitória).'],
 ['pergunta' => 'Fui demitido há mais de um ano. Ainda posso entrar com ação?', 'resposta' => 'Na Justiça do Trabalho, o prazo prescricional é de 2 anos após o fim do contrato, podendo cobrar os últimos 5 anos trabalhados. Não espere mais — cada dia conta.'],
 ['pergunta' => 'Meu benefício do INSS foi negado. O que fazer?', 'resposta' => 'Um indeferimento não é o fim. É possível interpor recurso administrativo, protocolar nova solicitação ou ingressar com ação judicial. Em muitos casos, obtemos o benefício com pagamento dos meses em atraso.'],
 ['pergunta' => 'O atendimento é presencial ou pode ser online?', 'resposta' => 'Atendemos presencialmente em nossa sede e também realizamos consultas por videochamada para clientes de outras regiões. Todo o processo pode ser acompanhado à distância com total segurança.'],
 ['pergunta' => 'Trabalho registrado mas meu patrão descumpre a CLT. O que posso fazer?', 'resposta' => 'Você pode entrar com ação na Justiça do Trabalho sem precisar sair do emprego. Também é possível pedir a rescisão indireta, que é o equivalente a uma demissão sem justa causa — mas solicitada pelo empregado, quando o empregador descumpre obrigações.'],
];
$faq_items = have_rows('faq_items') ? get_field('faq_items') : $faq_defaults;
?>
<section id="faq">
 <div class="container">
  <div class="faq-grid">
   <div class="faq-left">
    <span class="tag reveal"><?php echo esc_html($faq_tag); ?></span>
    <h2 class="faq-heading reveal">
     <?php if ($faq_titulo_lines) : ?>
      <?php echo implode('<br />', $faq_titulo_lines); ?><br /><em><?php echo $faq_titulo_last; ?></em>
     <?php else : ?>
      <em><?php echo $faq_titulo_last; ?></em>
     <?php endif; ?>
    </h2>
    <p class="faq-sub reveal"><?php echo esc_html($faq_sub); ?></p>
   </div>

   <ul class="faq-list reveal">
    <?php foreach ($faq_items as $faq) :
     $pergunta = isset($faq['pergunta']) ? esc_html($faq['pergunta']) : '';
     $resposta = isset($faq['resposta']) ? esc_html($faq['resposta']) : '';
    ?>
    <li class="faq-item">
     <button class="faq-question" type="button">
      <?php echo $pergunta; ?>
      <span class="faq-icon">+</span>
     </button>
     <div class="faq-answer">
      <div class="faq-answer-inner"><?php echo $resposta; ?></div>
     </div>
    </li>
    <?php endforeach; ?>
   </ul>
  </div>
 </div>
</section>

<!-- ======================================
       CTA FINAL
  ======================================= -->
<section id="cta">
 <div class="cta-bg"></div>
 <div class="container">
  <div class="cta-content">
   <h2 class="cta-title reveal">
    Não deixe seus direitos<br /><em>prescreverem.</em>
   </h2>
   <p class="cta-sub reveal">
    Uma consulta pode mudar o rumo da sua vida. Fale agora com o Dr.
    Douglas Silveira — sem compromisso, sem jargão jurídico.
   </p>
   <div class="cta-buttons reveal">
    <a href="https://wa.me/5548999999999?text=Olá,%20vim%20pelo%20site%20e%20gostaria%20de%20agendar%20uma%20consulta."
     class="btn-wpp">
     <svg viewBox="0 0 24 24" fill="currentColor">
      <path
       d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
     </svg>
     Falar pelo WhatsApp
    </a>
   </div>
   <p class="cta-note reveal">
    Resposta em até 24 horas úteis &nbsp;·&nbsp; Atendimento presencial
    e online
   </p>
  </div>
 </div>
</section>

<!-- WhatsApp flutuante -->
<a href="https://wa.me/5548999999999?text=Olá,%20vim%20pelo%20site%20e%20gostaria%20de%20agendar%20uma%20consulta."
 class="wpp-float" aria-label="Falar pelo WhatsApp" target="_blank" rel="noopener">
 <svg viewBox="0 0 24 24" fill="white">
  <path
   d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
 </svg>
</a>

<!-- ======================================
       JAVASCRIPT — GSAP + Interactions
  ======================================= -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.faq-question').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var item = btn.closest('.faq-item');
      var isOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach(function (i) { i.classList.remove('open'); });
      if (!isOpen) item.classList.add('open');
    });
  });
});
</script>

<?php get_footer() ?>