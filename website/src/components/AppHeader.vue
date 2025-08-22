<template>
  <nav class="navbar navbar-expand-lg fixed-top">
    <div class="container-fluid">
      <router-link class="navbar-brand me-auto" to="/">
        <img
          src="/Sauti-Yetu-main/sylogo1.png"
          alt="Sauti Yetu Foundation"
          width="85"
          height="48"
        />
      </router-link>

      <div
        class="offcanvas offcanvas-end"
        tabindex="-1"
        id="offcanvasNavbar"
        aria-labelledby="offcanvasNavbarLabel"
      >
        <div class="offcanvas-header">
          <router-link class="navbar-brand" to="/">
            <img
              src="/Sauti-Yetu-main/sylogo1.png"
              alt="Sauti Yetu Foundation"
              width="60"
              height="40"
            />
          </router-link>
          <h5 class="offcanvas-title" id="offcanvasNavbarLabel">Sauti Yetu Foundation</h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="offcanvas"
            aria-label="Close"
          ></button>
        </div>

        <div class="offcanvas-body">
          <ul class="navbar-nav justify-content-center flex-grow-1 pe-3">
            <li class="nav-item">
              <router-link class="nav-link mx-lg-2" :class="{ active: $route.path === '/' }" to="/"
                >Home</router-link
              >
            </li>
            <li class="nav-item">
              <router-link
                class="nav-link mx-lg-2"
                :class="{ active: $route.path === '/about-us' }"
                to="/about-us"
                >About Us</router-link
              >
            </li>
            <li class="nav-item">
              <router-link
                class="nav-link mx-lg-2"
                :class="{ active: $route.path === '/programs' }"
                to="/programs"
                >Programs</router-link
              >
            </li>
            <li class="nav-item">
              <router-link
                class="nav-link mx-lg-2"
                :class="{ active: $route.path === '/news' }"
                to="/news"
                >News</router-link
              >
            </li>
            <li class="nav-item">
              <router-link
                class="nav-link mx-lg-2"
                :class="{ active: $route.path === '/gallery' }"
                to="/gallery"
                >Gallery</router-link
              >
            </li>
            <li class="nav-item">
              <router-link
                class="nav-link mx-lg-2"
                :class="{ active: $route.path === '/team' }"
                to="/team"
                >Team</router-link
              >
            </li>
            <li class="nav-item">
              <router-link
                class="nav-link mx-lg-2"
                :class="{ active: $route.path === '/contact' }"
                to="/contact"
                >Contact Us</router-link
              >
            </li>
          </ul>
        </div>
      </div>
      <router-link to="/donate" class="Subscribe">DONATE</router-link>
      <button
        class="navbar-toggler"
        type="button"
        data-bs-toggle="offcanvas"
        data-bs-target="#offcanvasNavbar"
        aria-controls="offcanvasNavbar"
        aria-label="Toggle navigation"
      >
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>
  </nav>
</template>

<script setup>
import { useRoute } from 'vue-router'

const $route = useRoute()
</script>
