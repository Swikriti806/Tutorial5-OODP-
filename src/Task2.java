interface Shape{   
	void draw();
}

class Circle implements Shape{
	public void draw() {
		System.out.println("Drawing Cricle");
	}
}

class Rectangle implements Shape{
	public void draw() {
		System.out.println("Drawing Rectangle");
	}
}

class Triangle implements Shape {
    public void draw() {
        System.out.println("Drawing Triangle");
    }
}

class ShapeDrawer {
    public void drawShape(Shape shape) {
        shape.draw();
    }
}
public class Task2 {
	public static void main(String[] args) {

        ShapeDrawer drawer = new ShapeDrawer();

        Shape s1 = new Circle();
        Shape s2 = new Rectangle();
        Shape s3 = new Triangle();

        drawer.drawShape(s1);
        drawer.drawShape(s2);
        drawer.drawShape(s3);			
	}
}
