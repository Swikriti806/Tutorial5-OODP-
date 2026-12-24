//class Bird {
//    public void fly() {
//        System.out.println("Bird is flying");
//    }
//}
//
//class Penguin extends Bird {
//    @Override
//    public void fly() {
//        throw new UnsupportedOperationException(
//            "Penguins cannot fly"
//        );
//    }
//}
//
//public class Task3 {
//    public static void main(String[] args) {
//
//        Bird bird = new Penguin();
//
//        bird.fly();
//    }
//}

class Bird {
    public void eat() {
        System.out.println("Bird is eating");
    }
}

interface Flyable {
    void fly();
}

class Sparrow extends Bird implements Flyable {
    public void fly() {
        System.out.println("Sparrow is flying");
    }
}

class Penguin extends Bird {
    public void swim() {
        System.out.println("Penguin is swimming");
    }
}

public class Task3 {

    public static void letBirdFly(Flyable bird) {
        bird.fly();
    }

    public static void main(String[] args) {

        Sparrow sparrow = new Sparrow();
        Penguin penguin = new Penguin();

        sparrow.eat();
        letBirdFly(sparrow);

        penguin.eat();
        penguin.swim();
    }
}