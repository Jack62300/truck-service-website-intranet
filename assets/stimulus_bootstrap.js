// assets/stimulus_bootstrap.js
import { Application } from '@hotwired/stimulus';
import controllerDefinitions from './controllers.json';

const application = Application.start();

// ⚠️ ON ENTRE DANS controllerDefinitions.controllers
Object.entries(controllerDefinitions.controllers).forEach(
  ([name, definition]) => {
    // Ignore les packages (ex: @symfony/ux-turbo)
    if (name.startsWith('@')) {
      return;
    }

    if (definition.enabled) {
      import(
        /* webpackChunkName: "stimulus-[request]" */
        `./controllers/${name}_controller.js`
      ).then(module => {
        application.register(name, module.default);
      });
    }
  }
);

window.Stimulus = application;
