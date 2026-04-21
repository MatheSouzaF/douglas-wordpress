</main>

<?php
$footer_logo       = get_field('footer_logo', 'option')       ?: get_template_directory_uri() . '/assets/dist/img/Capa.webp';
$footer_nome       = get_field('footer_nome', 'option')       ?: 'Douglas Silveira Advocacia';
$footer_disclaimer = get_field('footer_disclaimer', 'option') ?: 'Este site tem caráter informativo e não constitui consulta jurídica.';
$footer_oab        = get_field('footer_oab', 'option')        ?: 'OAB/SC XXXXX';
$footer_cidade     = get_field('footer_cidade', 'option')     ?: 'Florianópolis — SC';
$footer_ano        = date('Y');
?>
<footer>
 <div class="container footer-inner">
  <img src="<?php echo esc_url($footer_logo); ?>" alt="<?php echo esc_attr($footer_nome); ?>" class="footer-logo"
   onerror="this.style.display = 'none'" />
  <div class="footer-meta">
   © <?php echo $footer_ano; ?> <?php echo esc_html($footer_nome); ?> · Todos os direitos reservados<br />
   <?php echo esc_html($footer_disclaimer); ?>
  </div>
  <div class="footer-oab">
   <?php echo esc_html($footer_oab); ?><br />
   <span style="color: var(--border)"><?php echo esc_html($footer_cidade); ?></span>
  </div>
 </div>
</footer>

<?php wp_footer(); ?>
</body>

</html>