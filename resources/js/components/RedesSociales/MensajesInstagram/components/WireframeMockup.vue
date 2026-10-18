<template>
  <v-card class="wireframe-card" elevation="0">
    <v-card-title class="wireframe-title">
      Wireframe - Instagram Business Messages
    </v-card-title>
    <v-card-text>
      <div class="wireframe-topbar">
        <div class="wf-block wf-account"></div>
        <div class="wf-block wf-status"></div>
      </div>

      <div class="wireframe-actions">
        <div class="wf-chip" v-for="action in 5" :key="action"></div>
      </div>

      <div class="wireframe-layout">
        <section class="wf-col wf-col-left">
          <div class="wf-search"></div>
          <div class="wf-list-item" v-for="n in 6" :key="`left-${n}`">
            <div class="wf-avatar"></div>
            <div class="wf-lines">
              <div class="wf-line wf-line-lg"></div>
              <div class="wf-line"></div>
            </div>
            <div class="wf-pill"></div>
          </div>
        </section>

        <section class="wf-col wf-col-center">
          <div class="wf-chat-header"></div>
          <div class="wf-messages">
            <div class="wf-bubble wf-bubble-in"></div>
            <div class="wf-bubble wf-bubble-out"></div>
            <div class="wf-bubble wf-bubble-in"></div>
            <div class="wf-bubble wf-bubble-out wf-bubble-image"></div>
          </div>
          <div class="wf-composer"></div>
        </section>

        <section class="wf-col wf-col-right">
          <div class="wf-profile"></div>
          <div class="wf-line wf-line-lg"></div>
          <div class="wf-line"></div>
          <div class="wf-line"></div>
          <div class="wf-tags">
            <div class="wf-chip" v-for="n in 3" :key="`tag-${n}`"></div>
          </div>
          <div class="wf-notes"></div>
        </section>
      </div>
    </v-card-text>
  </v-card>
</template>

<style scoped>
.wireframe-card {
  border: 1px dashed #b4c6d8;
  border-radius: 20px;
  background: linear-gradient(145deg, #f6f9fc 0%, #ecf3f8 100%);
}

.wireframe-title {
  font-weight: 700;
  color: #12324f;
}

.wireframe-topbar {
  display: flex;
  justify-content: space-between;
  margin-bottom: 12px;
}

.wf-block {
  height: 28px;
  border-radius: 10px;
  background: #d8e3ee;
}

.wf-account {
  width: 220px;
}

.wf-status {
  width: 130px;
}

.wireframe-actions {
  display: flex;
  gap: 8px;
  margin-bottom: 14px;
}

.wireframe-layout {
  display: grid;
  grid-template-columns: 300px 1fr 300px;
  gap: 12px;
  min-height: 500px;
}

.wf-col {
  border: 1px solid #d6e1ec;
  border-radius: 16px;
  background: #ffffff;
  padding: 12px;
}

.wf-search,
.wf-chat-header,
.wf-composer,
.wf-profile,
.wf-notes {
  height: 44px;
  border-radius: 12px;
  background: #ecf2f8;
  margin-bottom: 10px;
}

.wf-list-item {
  display: grid;
  grid-template-columns: 36px 1fr auto;
  gap: 8px;
  align-items: center;
  padding: 8px 0;
}

.wf-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: #d1dfec;
}

.wf-lines {
  display: grid;
  gap: 6px;
}

.wf-line {
  height: 8px;
  border-radius: 99px;
  background: #d8e3ee;
}

.wf-line-lg {
  width: 70%;
}

.wf-pill,
.wf-chip {
  width: 46px;
  height: 18px;
  border-radius: 99px;
  background: #d5e1ec;
}

.wf-messages {
  display: grid;
  gap: 10px;
}

.wf-bubble {
  height: 44px;
  width: 55%;
  border-radius: 12px;
  background: #eaf3ff;
}

.wf-bubble-out {
  justify-self: end;
  background: #d8f3e8;
}

.wf-bubble-image {
  height: 80px;
}

.wf-tags {
  display: flex;
  gap: 8px;
  margin: 12px 0;
}

.wf-notes {
  height: 120px;
}

@media (max-width: 1180px) {
  .wireframe-layout {
    grid-template-columns: 1fr;
  }
}
</style>
