import "kirby-types/panel-globals";
import ConsentCheckView from "./ConsentCheckView.vue";

window.panel.plugin("slothiestudio/consent", {
  components: {
    "k-consent-check-view": ConsentCheckView,
  },
});
