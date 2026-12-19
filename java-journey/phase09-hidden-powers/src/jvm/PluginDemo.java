package jvm;

import java.net.URLClassLoader;
import java.io.File;

// Load a class at runtime from a folder - the base of plugin systems
// (and of how messaging apps load plugins/extensions)
public class PluginDemo {
    public static void main(String[] args) throws Exception {
        File plugins = new File("plugins");
        if (!plugins.exists()) {
            System.out.println("create a plugins/ folder with compiled classes first");
            return;
        }
        try (var loader = new URLClassLoader(new java.net.URL[]{ plugins.toURI().toURL() })) {
            Class<?> pluginClass = loader.loadClass("MyPlugin");  // MyPlugin.class inside plugins/
            Object plugin = pluginClass.getDeclaredConstructor().newInstance();
            System.out.println("loaded plugin: " + plugin.getClass().getName());
            pluginClass.getMethod("run").invoke(plugin);
        }
    }
}
