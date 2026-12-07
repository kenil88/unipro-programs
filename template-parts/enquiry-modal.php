<?php
/**
 * "Register your interest" popup (Figma: Lead form popup + Thank you alert).
 * Opened by any element with [data-enquiry-open]. Uses the native <dialog>.
 *
 * @package UniPro
 */

$unipro_options    = unipro_enquiry_options();
$unipro_programmes = unipro_enquiry_programmes();
$unipro_cities     = $unipro_options['countries'];
?>
<dialog class="modal" id="enquiry-modal" aria-labelledby="enquiry-modal-title">
	<div class="modal__head">
		<h2 class="modal__title" id="enquiry-modal-title"><?php esc_html_e( 'Register your interest', 'unipro' ); ?></h2>
		<button type="button" class="modal__close" data-enquiry-close<?php unipro_the_track_attr( 'button', 'close-enquiry-form', 'enquiry-form', 'componentButton' ); ?>>
			<?php unipro_the_icon( 'close' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Close', 'unipro' ); ?></span>
		</button>
	</div>

	<form class="enquiry-form" novalidate data-cities="<?php echo esc_attr( wp_json_encode( $unipro_cities ) ); ?>">
		<input type="hidden" name="_nonce" value="<?php echo esc_attr( wp_create_nonce( 'unipro_enquiry' ) ); ?>">
		<div class="enquiry-form__hp" aria-hidden="true">
			<label for="enq-website"><?php esc_html_e( 'Leave this field empty', 'unipro' ); ?></label>
			<input type="text" id="enq-website" name="website" tabindex="-1" autocomplete="off">
		</div>

		<div class="enquiry-form__body">
			<p class="form-error" data-form-error role="alert" hidden></p>

			<div class="field field--full">
				<label for="enq-as"><?php esc_html_e( 'I am enquiring as', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<select id="enq-as" name="enquiring_as" required>
					<option value=""><?php esc_html_e( 'Select an option', 'unipro' ); ?></option>
					<?php foreach ( $unipro_options['enquiring_as'] as $unipro_value => $unipro_label ) : ?>
						<option value="<?php echo esc_attr( $unipro_value ); ?>"><?php echo esc_html( $unipro_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="field__error" id="enq-as-error"></p>
			</div>

			<div class="field">
				<label for="enq-level"><?php esc_html_e( 'Level of interest', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<select id="enq-level" name="level" required>
					<option value=""><?php esc_html_e( 'Select an option', 'unipro' ); ?></option>
					<?php foreach ( unipro_get_program_types() as $unipro_term ) : ?>
						<option value="<?php echo esc_attr( $unipro_term->slug ); ?>"><?php echo esc_html( $unipro_term->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="field__error" id="enq-level-error"></p>
			</div>

			<div class="field">
				<label for="enq-programme"><?php esc_html_e( 'Programme of interest', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<select id="enq-programme" name="programme" required>
					<option value=""><?php esc_html_e( 'Select an option', 'unipro' ); ?></option>
					<?php foreach ( $unipro_programmes as $unipro_programme ) : ?>
						<option value="<?php echo esc_attr( $unipro_programme['id'] ); ?>" data-level="<?php echo esc_attr( $unipro_programme['level'] ); ?>"><?php echo esc_html( $unipro_programme['title'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="field__error" id="enq-programme-error"></p>
			</div>

			<div class="field">
				<label for="enq-first"><?php esc_html_e( 'First name', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="text" id="enq-first" name="first_name" autocomplete="given-name" maxlength="60" required>
				<p class="field__error" id="enq-first-error"></p>
			</div>

			<div class="field">
				<label for="enq-last"><?php esc_html_e( 'Last name', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="text" id="enq-last" name="last_name" autocomplete="family-name" maxlength="60" required>
				<p class="field__error" id="enq-last-error"></p>
			</div>

			<div class="field">
				<label for="enq-country"><?php esc_html_e( 'Country', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<select id="enq-country" name="country" required>
					<option value=""><?php esc_html_e( 'Select an option', 'unipro' ); ?></option>
					<?php foreach ( array_keys( $unipro_cities ) as $unipro_country ) : ?>
						<option value="<?php echo esc_attr( $unipro_country ); ?>"><?php echo esc_html( $unipro_country ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="field__error" id="enq-country-error"></p>
			</div>

			<div class="field">
				<label for="enq-city"><?php esc_html_e( 'City', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<select id="enq-city" name="city" required disabled>
					<option value=""><?php esc_html_e( 'Select an option', 'unipro' ); ?></option>
				</select>
				<p class="field__error" id="enq-city-error"></p>
			</div>

			<div class="field">
				<label for="enq-phone"><?php esc_html_e( 'Phone number', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="tel" id="enq-phone" name="phone" autocomplete="tel" value="+91" inputmode="tel" maxlength="16" required>
				<p class="field__error" id="enq-phone-error"></p>
			</div>

			<div class="field">
				<label for="enq-email"><?php esc_html_e( 'Email', 'unipro' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="email" id="enq-email" name="email" autocomplete="email" maxlength="100" required>
				<p class="field__error" id="enq-email-error"></p>
			</div>
		</div>

		<div class="enquiry-form__foot">
			<p class="enquiry-form__consent">
				<?php
				printf(
					/* translators: 1: site name, 2: privacy policy link. */
					esc_html__( 'By clicking the button below, you agree to receive communications via Email/Call/WhatsApp/SMS about this academic program and other academic programs from %1$s or its trusted third-party partners and service providers. %2$s', 'unipro' ),
					esc_html( get_bloginfo( 'name' ) ),
					get_privacy_policy_url() ? '<a href="' . esc_url( get_privacy_policy_url() ) . '" target="_blank" rel="noopener"' . unipro_track_attr( 'link', 'privacy-policy', 'enquiry-form', 'componentLink' ) . '>' . esc_html__( 'Privacy Policy', 'unipro' ) . '</a>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
				);
				?>
			</p>
			<button type="submit" class="btn btn--yellow btn--square" data-enquiry-submit<?php unipro_the_track_attr( 'button', 'submit-enquiry-form', 'enquiry-form', 'componentButton' ); ?>>
				<?php esc_html_e( 'Submit', 'unipro' ); ?>
			</button>
		</div>
	</form>

	<div class="enquiry-success" data-enquiry-success hidden tabindex="-1">
		<div class="alert alert--success" role="status">
			<?php unipro_the_icon( 'check-circle' ); ?>
			<div>
				<p class="alert__title"><?php esc_html_e( 'Thank you for registering your interest', 'unipro' ); ?></p>
				<p><?php esc_html_e( "We'll send you helpful information and updates about this programme, the application process, and more.", 'unipro' ); ?></p>
			</div>
		</div>
	</div>
</dialog>
