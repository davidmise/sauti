<template>
  <footer class="main-footer">
    <section class="top-footer">
      <div class="f-logo">
        <div class="logo-box">
          <h1 class="logo-title">Sauti Yetu Foundation</h1>
          <p>
            Building community capacity on the issues of people with special needs, including
            ensuring that people with special needs are independent in various issues.
          </p>
        </div>
      </div>

      <div class="label-menu-box">
        <h3 class="label-menu">Quick Links</h3>
        <ul class="menu-box">
          <li><router-link to="/">Home</router-link></li>
          <li><router-link to="/about-us">About Us</router-link></li>
          <li><router-link to="/programs">Programs</router-link></li>
          <li><router-link to="/news">News</router-link></li>
          <li><router-link to="/gallery">Gallery</router-link></li>
          <li><router-link to="/team">Team</router-link></li>
          <li><router-link to="/contact">Contact Us</router-link></li>
        </ul>
      </div>

      <div class="label-menu-box">
        <h3 class="label-menu">Contact Us</h3>
        <p>
          <strong>Head Office</strong> <br />
          Kizota Street,<br />
          <strong>Dodoma Tanzania.</strong><br />
          <br /><a class="E-mail" href="https://wa.me/+255716632555" target="_blank"
            >WhatsApp: <strong>+255 622 606 041.</strong></a
          >
          <br /><a class="E-mail" href="mailto:Sautiyetufoundation@gmail.com" target="_blank"
            >E-mail: <strong>Sautiyetufoundation@gmail.com</strong></a
          >
        </p>
      </div>

      <div class="label-menu-box newsletter-box">
        <h3 class="label-menu">Newsletter</h3>
        <p class="newsletter-message">
          We invite you to learn more about how you can support our organization and help create a
          more inclusive and compassionate society. Together, we can build a brighter future for
          all.
        </p>
        <form class="input-box" @submit.prevent="handleNewsletterSubmit">
          <input
            v-model="newsletterEmail"
            class="email-input"
            placeholder="Enter Your Email"
            type="email"
            name="email"
            required
            :disabled="submitting"
          />
          <button
            type="submit"
            class="send-btn"
            :disabled="submitting"
          >
            <i class="fa-regular fa-paper-plane"></i>
          </button>
        </form>
        <div v-if="newsletterMessage" :class="newsletterSuccess ? 'success-message' : 'error-message'">
          {{ newsletterMessage }}
        </div>
      </div>
    </section>

    <hr class="rounded" />

    <section class="bottom-footer">
      <p class="copyright-txt">
        <strong>Sauti Yetu Foundation © {{ currentYear }} | All Rights Reserved</strong>
        <br />Designed by
        <a class="CEO" href="https://linktr.ee/KamboyCEO" target="_blank">KamboyCEO.</a>
      </p>
      <div class="social-links">
        <!-- Add social media links here if available -->
      </div>
    </section>
  </footer>
</template>

<script setup>
import { ref } from 'vue'
import { subscribeToNewsletter } from '../services/content'

const currentYear = ref(new Date().getFullYear())
const newsletterEmail = ref('')
const submitting = ref(false)
const newsletterMessage = ref('')
const newsletterSuccess = ref(false)

const handleNewsletterSubmit = async () => {
  if (!newsletterEmail.value.trim()) return

  submitting.value = true
  newsletterMessage.value = ''

  try {
    const response = await subscribeToNewsletter(newsletterEmail.value)

    if (response.success) {
      newsletterSuccess.value = true
      newsletterMessage.value = 'Successfully subscribed to newsletter!'
      newsletterEmail.value = ''
    } else {
      newsletterSuccess.value = false
      newsletterMessage.value = response.error || 'Subscription failed. Please try again.'
    }
  } catch (error) {
    console.error('[NEWSLETTER] Subscription failed:', error)
    newsletterSuccess.value = false
    newsletterMessage.value = 'An error occurred. Please try again later.'
  } finally {
    submitting.value = false

    // Clear message after 5 seconds
    setTimeout(() => {
      newsletterMessage.value = ''
    }, 5000)
  }
}
</script>

<style scoped>
.success-message {
  color: #28a745;
  font-size: 0.875rem;
  margin-top: 0.5rem;
}

.error-message {
  color: #dc3545;
  font-size: 0.875rem;
  margin-top: 0.5rem;
}

.send-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.email-input:disabled {
  opacity: 0.6;
}
</style>
